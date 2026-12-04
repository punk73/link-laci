<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BulkPasteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private const WHATSAPP = "Kak ini list yg mau dipromo minggu ini 😊\n"
        ."https://s.shopee.co.id/7fKq1xYz serum\n"
        ."https://shopee.co.id/Gamis-Rayon-i.48211.90577 \n"
        ."tumbler https://s.shopee.co.id/2Lm9Pq\n"
        ."https://id.shp.ee/aB12cd\n"
        .'https://s.shopee.co.id/8AkxQ2';

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function preview(string $text): array
    {
        return $this->postJson('/api/links/preview', ['text' => $text])->assertOk()->json();
    }

    public function test_paste_page_renders_with_prefill(): void
    {
        $this->get('/tambah?text='.urlencode('lihat https://s.shopee.co.id/abc'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Paste')
                ->where('prefill', 'lihat https://s.shopee.co.id/abc'));
    }

    public function test_whatsapp_message_with_five_links_gives_five_rows(): void
    {
        $data = $this->preview(self::WHATSAPP);

        $this->assertCount(5, $data['rows']);
        $this->assertSame(5, $data['found']);
        $this->assertSame(0, $data['merged']);
        $this->assertSame(48211, $data['rows'][1]['shop_id']);
        $this->assertTrue($data['rows'][0]['is_short']);
        $this->assertNull($data['rows'][0]['existing']);
    }

    public function test_same_product_twice_in_a_batch_is_merged_by_ids(): void
    {
        $data = $this->preview(
            "https://shopee.co.id/Gamis-i.48211.90577\nhttps://shopee.co.id/product/48211/90577?utm=wa\nhttps://s.shopee.co.id/X"
        );

        $this->assertCount(2, $data['rows']);
        $this->assertSame(1, $data['merged']);
        $this->assertSame(3, $data['found']);
    }

    public function test_preview_flags_saved_and_trashed_duplicates(): void
    {
        $saved = Product::factory()->for($this->user)->create(['shop_id' => 48211, 'item_id' => 90577, 'title' => 'Gamis Rayon']);
        $trashed = Product::factory()->for($this->user)->create([
            'shop_id' => null, 'item_id' => null, 'original_url' => 'https://s.shopee.co.id/2Lm9Pq',
        ]);
        $trashed->delete();

        $rows = collect($this->preview(self::WHATSAPP)['rows'])->keyBy('url');

        $gamis = $rows['https://shopee.co.id/Gamis-Rayon-i.48211.90577']['existing'];
        $this->assertSame($saved->id, $gamis['id']);
        $this->assertFalse($gamis['trashed']);

        $tumbler = $rows['https://s.shopee.co.id/2Lm9Pq']['existing'];
        $this->assertSame($trashed->id, $tumbler['id']);
        $this->assertTrue($tumbler['trashed']);

        $this->assertNull($rows['https://s.shopee.co.id/7fKq1xYz']['existing']);
    }

    public function test_another_users_products_are_not_duplicates(): void
    {
        Product::factory()->for(User::factory()->create())->create(['shop_id' => 48211, 'item_id' => 90577]);

        $rows = $this->preview(self::WHATSAPP)['rows'];

        $this->assertNull($rows[1]['existing']);
    }

    public function test_saving_creates_partial_products_for_every_link(): void
    {
        $items = array_map(fn ($r) => ['url' => $r['url'], 'action' => 'save'], $this->preview(self::WHATSAPP)['rows']);

        $this->post('/tambah', ['items' => $items])
            ->assertRedirect('/')
            ->assertSessionHas('toast', '5 link disimpan');

        $this->assertSame(5, Product::count());
        $this->assertSame(5, Product::where('status', Product::STATUS_PARTIAL)->count());
        $this->assertSame(90577, Product::where('shop_id', 48211)->sole()->item_id);
    }

    public function test_manual_fields_are_parsed_and_complete_the_product(): void
    {
        $this->post('/tambah', ['items' => [[
            'url' => 'https://shopee.co.id/Serum-i.1.2',
            'fields' => ['title' => 'Serum Niacinamide', 'custom_title' => 'Serum andalan', 'price' => 'Rp89.000', 'commission_rate' => '8,5%'],
        ]]])->assertSessionHasNoErrors();

        $p = Product::sole();
        $this->assertSame(89000, $p->price);
        $this->assertSame(8.5, $p->commission_rate);
        $this->assertSame('Serum andalan', $p->custom_title);
        $this->assertSame(Product::STATUS_COMPLETE, $p->status);
    }

    public function test_existing_product_is_skipped_by_default_and_never_copied(): void
    {
        Product::factory()->for($this->user)->create(['shop_id' => 1, 'item_id' => 2, 'notes' => 'lama']);

        foreach (['save', 'skip'] as $action) {
            $this->post('/tambah', ['items' => [[
                'url' => 'https://shopee.co.id/product/1/2', 'action' => $action, 'fields' => ['notes' => 'baru'],
            ]]])->assertSessionHas('toast', '1 dilewati');
        }

        $this->assertSame(1, Product::count());
        $this->assertSame('lama', Product::sole()->notes);
    }

    public function test_update_action_refreshes_the_existing_product(): void
    {
        $p = Product::factory()->for($this->user)->create(['shop_id' => 1, 'item_id' => 2, 'price' => 1000]);

        $this->post('/tambah', ['items' => [[
            'url' => 'https://shopee.co.id/x-i.1.2', 'action' => 'update', 'fields' => ['price' => '2.500'],
        ]]])->assertSessionHas('toast', '1 diperbarui');

        $this->assertSame(2500, $p->fresh()->price);
        $this->assertSame(1, Product::count());
    }

    public function test_trashed_duplicate_is_restored(): void
    {
        $p = Product::factory()->for($this->user)->create(['shop_id' => 1, 'item_id' => 2]);
        $p->delete();

        $this->post('/tambah', ['items' => [['url' => 'https://shopee.co.id/product/1/2', 'action' => 'update']]])
            ->assertSessionHas('toast', '1 dipulihkan');

        $this->assertNotSoftDeleted($p);
    }

    public function test_batch_internal_duplicates_are_saved_once(): void
    {
        $this->post('/tambah', ['items' => [
            ['url' => 'https://shopee.co.id/a-i.7.8'],
            ['url' => 'https://shopee.co.id/product/7/8'],
            ['url' => 'https://s.shopee.co.id/ZZ'],
            ['url' => 'https://s.shopee.co.id/ZZ/'],
        ]])->assertSessionHas('toast', '2 link disimpan · 2 dilewati');

        $this->assertSame(2, Product::count());
    }

    public function test_resolved_url_supplies_ids_for_a_short_link(): void
    {
        Product::factory()->for($this->user)->create(['shop_id' => 9, 'item_id' => 10]);

        $this->post('/tambah', ['items' => [[
            'url' => 'https://s.shopee.co.id/new', 'resolved_url' => 'https://shopee.co.id/product/9/10',
        ]]])->assertSessionHas('toast', '1 dilewati');

        $this->assertSame(1, Product::count());
    }

    public function test_invalid_rows_and_fields_are_rejected(): void
    {
        $this->post('/tambah', ['items' => []])->assertSessionHasErrors('items');
        $this->post('/tambah', ['items' => [['url' => 'https://s.shopee.co.id/a', 'fields' => ['commission_rate' => '250']]]])
            ->assertSessionHasErrors('items.0.fields.commission_rate');
        $this->post('/tambah', ['items' => [['url' => 'https://s.shopee.co.id/a', 'fields' => ['image_url' => 'javascript:alert(1)']]]])
            ->assertSessionHasErrors('items.0.fields.image_url');
        $this->post('/tambah', ['items' => array_fill(0, 101, ['url' => 'https://s.shopee.co.id/a'])])
            ->assertSessionHasErrors('items');

        // Non-Shopee URLs inside the batch are silently dropped, never saved.
        $this->post('/tambah', ['items' => [['url' => 'https://tokopedia.com/x']]])->assertSessionHas('toast', '1 dilewati');
        $this->assertSame(0, Product::count());
    }

    public function test_preview_validates_input(): void
    {
        $this->postJson('/api/links/preview', ['text' => ''])->assertStatus(422);
        $this->postJson('/api/links/preview', ['text' => str_repeat('a', 20001)])->assertStatus(422);
        $this->assertSame([], $this->preview('tidak ada link di sini')['rows']);
    }

    public function test_preview_caps_at_one_hundred_links(): void
    {
        $text = implode("\n", array_map(fn ($i) => "https://s.shopee.co.id/L{$i}", range(1, 120)));

        $data = $this->preview($text);

        $this->assertCount(100, $data['rows']);
        $this->assertTrue($data['truncated']);
    }
}
