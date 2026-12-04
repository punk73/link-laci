<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret-1234567890';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.cron_secret' => self::SECRET]);
    }

    public function test_requires_the_secret_header(): void
    {
        $this->postJson('/internal/maintenance')->assertNotFound();
        $this->postJson('/internal/maintenance', [], ['X-Cron-Secret' => 'wrong'])->assertNotFound();

        config(['app.cron_secret' => '']);
        $this->postJson('/internal/maintenance', [], ['X-Cron-Secret' => ''])->assertNotFound();
    }

    public function test_cleans_trash_and_idle_empty_guests(): void
    {
        $owner = User::factory()->create();
        $old = Product::factory()->for($owner)->create();
        $old->delete();
        Product::withoutGlobalScopes()->withTrashed()->whereKey($old->id)->update(['deleted_at' => now()->subDays(31)]);
        $recent = Product::factory()->for($owner)->create();
        $recent->delete();

        $idleEmpty = User::factory()->create(['last_active_at' => now()->subDays(181)]);
        $idleWithLinks = User::factory()->create(['last_active_at' => now()->subDays(400)]);
        Product::factory()->for($idleWithLinks)->create();
        $activeEmpty = User::factory()->create(['last_active_at' => now()->subDays(10)]);
        $googleIdle = User::factory()->google()->create(['last_active_at' => now()->subDays(400)]);

        $this->postJson('/internal/maintenance', [], ['X-Cron-Secret' => self::SECRET])->assertOk();

        $this->assertNull(Product::withoutGlobalScopes()->withTrashed()->find($old->id));
        $this->assertNotNull(Product::withoutGlobalScopes()->withTrashed()->find($recent->id));

        $this->assertModelMissing($idleEmpty);
        $this->assertModelExists($idleWithLinks);
        $this->assertModelExists($activeEmpty);
        $this->assertModelExists($googleIdle);
    }
}
