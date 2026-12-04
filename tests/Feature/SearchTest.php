<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use App\Services\ProductSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function make(array $attrs): Product
    {
        return Product::factory()->for($this->user)->create($attrs);
    }

    private function titles(string $query): array
    {
        return collect($this->getJson('/api/products?'.$query)->assertOk()->json('items'))->pluck('title')->all();
    }

    public function test_matches_title_nickname_shop_and_notes(): void
    {
        $this->make(['title' => 'Serum Niacinamide 10%', 'shop_name' => 'Glowlab Official']);
        $this->make(['title' => 'Gamis Rayon', 'custom_title' => 'Gamis lebaran', 'notes' => 'voucher toko 10rb']);
        $this->make(['title' => 'Botol Minum']);

        $this->assertSame(['Serum Niacinamide 10%'], $this->titles('q=niacin'));
        $this->assertSame(['Serum Niacinamide 10%'], $this->titles('q=GLOWLAB'));
        $this->assertSame(['Gamis Rayon'], $this->titles('q=lebaran'));
        $this->assertSame(['Gamis Rayon'], $this->titles('q=voucher'));
        $this->assertSame([], $this->titles('q=sepatu'));
    }

    public function test_matches_tags(): void
    {
        $p = $this->make(['title' => 'Serum']);
        $tag = Tag::create(['name' => 'review-pagi']);
        $p->tags()->attach($tag);
        $p->refreshSearchText();

        $this->assertSame(['Serum'], $this->titles('q=review-pagi'));
    }

    public function test_words_in_any_order(): void
    {
        $this->make(['title' => 'Botol Minum 1 Liter Motivasi']);

        $this->assertSame(['Botol Minum 1 Liter Motivasi'], $this->titles('q=motivasi botol'));
    }

    public function test_like_wildcards_are_literal(): void
    {
        $this->make(['title' => 'Diskon 50% semua']);
        $this->make(['title' => 'Harga 500 ribu']);

        $this->assertSame(['Diskon 50% semua'], $this->titles('q='.urlencode('50%')));
    }

    public function test_tabs_status_and_sort(): void
    {
        $a = $this->make(['title' => 'A', 'price' => 30000, 'is_favorite' => true, 'copy_count' => 2]);
        $b = $this->make(['title' => 'B', 'price' => 10000, 'copy_count' => 9]);
        $this->make(['title' => null, 'price' => null]);

        $this->assertSame(['A'], $this->titles('tab=favorit'));
        $this->assertSame(['B', 'A'], $this->titles('tab=sering'));
        $this->assertSame([null], $this->titles('status=partial'));
        $this->assertSame(['B', 'A', null], $this->titles('sort=price_low'));
    }

    public function test_paginates(): void
    {
        Product::factory()->for($this->user)->count(ProductSearch::PER_PAGE + 5)->create();

        $first = $this->getJson('/api/products')->json();
        $this->assertCount(ProductSearch::PER_PAGE, $first['items']);
        $this->assertTrue($first['has_more']);

        $second = $this->getJson('/api/products?page=2')->json();
        $this->assertCount(5, $second['items']);
        $this->assertFalse($second['has_more']);
        $this->assertEmpty(array_intersect(
            array_column($first['items'], 'id'),
            array_column($second['items'], 'id'),
        ));
    }
}
