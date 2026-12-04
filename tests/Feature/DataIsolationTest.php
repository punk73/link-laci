<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DataIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $alice;

    private User $bob;

    private Product $bobsProduct;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alice = User::factory()->create();
        $this->bob = User::factory()->create();
        Product::factory()->for($this->alice)->create(['title' => 'Milik Alice']);
        $this->bobsProduct = Product::factory()->for($this->bob)->create(['title' => 'Rahasia Bob']);
    }

    public function test_library_and_search_only_show_own_products(): void
    {
        $this->actingAs($this->alice)->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('total', 1)
            ->has('initial.items', 1)
            ->where('initial.items.0.title', 'Milik Alice'));

        $this->actingAs($this->alice)->getJson('/api/products?q=rahasia')
            ->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_cannot_view_or_change_another_users_product(): void
    {
        $id = $this->bobsProduct->id;
        $this->actingAs($this->alice);

        $this->get("/produk/{$id}")->assertNotFound();
        $this->put("/produk/{$id}", ['title' => 'Diretas'])->assertNotFound();
        $this->delete("/produk/{$id}")->assertNotFound();
        $this->postJson("/api/products/{$id}/favorite", ['value' => true])->assertNotFound();
        $this->postJson("/api/products/{$id}/copied")->assertNotFound();

        $fresh = Product::withoutGlobalScopes()->find($id);
        $this->assertSame('Rahasia Bob', $fresh->title);
        $this->assertFalse($fresh->is_favorite);
        $this->assertSame(0, $fresh->copy_count);
        $this->assertNull($fresh->deleted_at);
    }

    public function test_cannot_restore_or_purge_another_users_trash(): void
    {
        $this->bobsProduct->delete();
        $id = $this->bobsProduct->id;
        $this->actingAs($this->alice);

        $this->post("/sampah/{$id}/pulihkan")->assertNotFound();
        $this->delete("/sampah/{$id}")->assertNotFound();
        $this->get('/sampah')->assertInertia(fn (Assert $page) => $page->has('items', 0));

        $this->assertNotNull(Product::withoutGlobalScopes()->withTrashed()->find($id)->deleted_at);
    }

    public function test_bulk_copy_count_ignores_other_users_ids(): void
    {
        $this->actingAs($this->alice)
            ->postJson('/api/products/copied', ['ids' => [$this->bobsProduct->id]])
            ->assertOk()->assertJson(['updated' => 0]);

        $this->assertSame(0, Product::withoutGlobalScopes()->find($this->bobsProduct->id)->copy_count);
    }

    public function test_same_shopee_product_can_be_saved_by_two_users(): void
    {
        $url = "https://shopee.co.id/product/{$this->bobsProduct->shop_id}/{$this->bobsProduct->item_id}";

        $this->actingAs($this->alice)->post('/produk', ['original_url' => $url])->assertSessionHasNoErrors();

        $this->assertSame(2, Product::withoutGlobalScopes()->where('item_id', $this->bobsProduct->item_id)->count());
    }

    public function test_new_products_are_stamped_with_the_signed_in_user(): void
    {
        $this->actingAs($this->alice)->post('/produk', ['original_url' => 'https://s.shopee.co.id/AbC123']);

        $this->assertSame($this->alice->id, Product::withoutGlobalScopes()->latest('id')->first()->user_id);
    }
}
