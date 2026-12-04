<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_link_only_is_saved_as_partial(): void
    {
        $this->post('/produk', ['original_url' => 'https://s.shopee.co.id/7fKq1xYz'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $p = Product::sole();
        $this->assertSame(Product::STATUS_PARTIAL, $p->status);
        $this->assertNull($p->shop_id);
        $this->assertSame('manual', $p->source);
    }

    public function test_full_manual_entry_parses_rupiah_percent_and_ids(): void
    {
        $this->post('/produk', [
            'original_url' => 'https://shopee.co.id/Serum-Niacinamide-10-i.48211.90577?sp_atk=x',
            'title' => '  Serum <b>Niacinamide</b> 10%  ',
            'custom_title' => 'Serum glowing andalan',
            'price' => 'Rp89.000',
            'commission_rate' => '8,5%',
            'shop_name' => 'Glowlab Official',
            'notes' => 'Video review pagi',
        ])->assertSessionHasNoErrors();

        $p = Product::sole();
        $this->assertSame(48211, $p->shop_id);
        $this->assertSame(90577, $p->item_id);
        $this->assertSame('Serum Niacinamide 10%', $p->title, 'tags stripped, whitespace trimmed');
        $this->assertSame(89000, $p->price);
        $this->assertSame(8.5, $p->commission_rate);
        $this->assertSame(7565, $p->commissionEstimate());
        $this->assertSame(Product::STATUS_COMPLETE, $p->status);
        $this->assertSame('Serum glowing andalan', $p->displayTitle());
    }

    public function test_non_shopee_links_are_rejected(): void
    {
        foreach ([
            'https://tokopedia.com/x',
            'https://shopee.co.id.evil.com/product/1/2',
            'javascript:alert(1)',
            'ftp://shopee.co.id/x',
            '',
        ] as $url) {
            $this->post('/produk', ['original_url' => $url])->assertSessionHasErrors('original_url');
        }
        $this->assertSame(0, Product::count());
    }

    public function test_duplicate_is_detected_by_shop_and_item_id_not_raw_url(): void
    {
        $this->post('/produk', ['original_url' => 'https://shopee.co.id/Gamis-Rayon-i.48211.90577']);

        $this->post('/produk', ['original_url' => 'https://shopee.co.id/product/48211/90577?utm=wa'])
            ->assertSessionHasErrors('original_url');

        $this->assertSame(1, Product::count());
    }

    public function test_saving_a_trashed_duplicate_restores_it(): void
    {
        $p = Product::factory()->for($this->user)->create(['shop_id' => 5, 'item_id' => 6, 'notes' => 'lama']);
        $p->delete();

        $this->post('/produk', ['original_url' => 'https://shopee.co.id/x-i.5.6', 'notes' => 'baru'])
            ->assertRedirect("/produk/{$p->id}");

        $p->refresh();
        $this->assertFalse($p->trashed());
        $this->assertSame('baru', $p->notes);
        $this->assertSame(1, Product::withTrashed()->count());
    }

    public function test_detail_page_shows_the_product(): void
    {
        $p = Product::factory()->for($this->user)->create();

        $this->get("/produk/{$p->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Products/Show')
            ->where('product.id', $p->id)
            ->where('product.link', $p->affiliate_link));
    }

    public function test_update_completes_a_partial_product(): void
    {
        $p = Product::factory()->for($this->user)->partial()->create();
        $this->assertSame(Product::STATUS_PARTIAL, $p->status);

        $this->put("/produk/{$p->id}", ['title' => 'Botol Minum 1 Liter', 'price' => '32.900'])
            ->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame(Product::STATUS_COMPLETE, $p->status);
        $this->assertSame(32900, $p->price);
    }

    public function test_update_cannot_move_onto_another_products_ids(): void
    {
        Product::factory()->for($this->user)->create(['shop_id' => 1, 'item_id' => 2]);
        $other = Product::factory()->for($this->user)->create(['shop_id' => 3, 'item_id' => 4]);

        $this->put("/produk/{$other->id}", ['original_url' => 'https://shopee.co.id/product/1/2'])
            ->assertSessionHasErrors('original_url');
    }

    public function test_delete_moves_to_trash_then_restore_and_purge(): void
    {
        $p = Product::factory()->for($this->user)->create();

        $this->delete("/produk/{$p->id}")->assertRedirect('/');
        $this->assertSoftDeleted($p);
        $this->get('/sampah')->assertInertia(fn (Assert $page) => $page->has('items', 1));

        $this->post("/sampah/{$p->id}/pulihkan")->assertRedirect();
        $this->assertNotSoftDeleted($p);

        $p->delete();
        $this->delete("/sampah/{$p->id}")->assertRedirect();
        $this->assertModelMissing($p);
    }

    public function test_copy_and_favorite_endpoints(): void
    {
        $p = Product::factory()->for($this->user)->create();

        $this->postJson("/api/products/{$p->id}/copied")->assertOk()->assertJson(['copy_count' => 1]);
        $this->postJson('/api/products/copied', ['ids' => [$p->id]])->assertJson(['updated' => 1]);
        $this->postJson("/api/products/{$p->id}/favorite", ['value' => true])->assertJson(['is_favorite' => true]);

        $p->refresh();
        $this->assertSame(2, $p->copy_count);
        $this->assertNotNull($p->last_copied_at);
        $this->assertTrue($p->is_favorite);
    }

    public function test_share_link_prefers_affiliate_link(): void
    {
        $p = Product::factory()->for($this->user)->make(['original_url' => 'https://shopee.co.id/a-i.1.2', 'affiliate_link' => null]);
        $this->assertSame('https://shopee.co.id/a-i.1.2', $p->shareLink());

        $p->affiliate_link = 'https://s.shopee.co.id/xyz';
        $this->assertSame('https://s.shopee.co.id/xyz', $p->shareLink());
    }
}
