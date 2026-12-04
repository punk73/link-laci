<?php

namespace Tests\Unit;

use App\Support\ShopeeLink;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ShopeeLinkTest extends TestCase
{
    public static function shopeeUrls(): array
    {
        return [
            ['https://shopee.co.id/Serum-i.1.2'],
            ['https://s.shopee.co.id/7fKq1xYz'],
            ['http://shope.ee/abc'],
            ['https://id.shp.ee/aB12cd'],
            ['https://SHOPEE.CO.ID/product/1/2'],
        ];
    }

    #[DataProvider('shopeeUrls')]
    public function test_accepts_shopee_hosts(string $url): void
    {
        $this->assertTrue(ShopeeLink::isShopeeUrl($url));
    }

    public static function foreignUrls(): array
    {
        return [
            ['https://shopee.co.id.evil.com/x'],
            ['https://evilshopee.co.id/x'],
            ['https://tokopedia.com/x'],
            ['javascript:alert(1)'],
            ['shopee.co.id/product/1/2'], // no scheme
            ['https://shopee.com.my/product/1/2'], // not Indonesia
        ];
    }

    #[DataProvider('foreignUrls')]
    public function test_rejects_other_hosts(string $url): void
    {
        $this->assertFalse(ShopeeLink::isShopeeUrl($url));
    }

    public static function idUrls(): array
    {
        return [
            ['https://shopee.co.id/Gamis-Rayon-Polos-i.48211.90577', 48211, 90577],
            ['https://shopee.co.id/Gamis-Rayon-Polos-i.48211.90577?sp_atk=abc&xptdk=1', 48211, 90577],
            ['https://shopee.co.id/product/123456/9876543210', 123456, 9876543210],
            ['https://shopee.co.id/product/123456/9876543210/', 123456, 9876543210],
            ['https://shopee.co.id/Botol%20Minum-i.7.8', 7, 8],
        ];
    }

    #[DataProvider('idUrls')]
    public function test_parses_shop_and_item_ids(string $url, int $shop, int $item): void
    {
        $this->assertSame(['shop_id' => $shop, 'item_id' => $item], ShopeeLink::parseIds($url));
    }

    public function test_short_links_have_no_ids(): void
    {
        $this->assertNull(ShopeeLink::parseIds('https://s.shopee.co.id/7fKq1xYz'));
        $this->assertTrue(ShopeeLink::isShortLink('https://s.shopee.co.id/7fKq1xYz'));
        $this->assertTrue(ShopeeLink::isShortLink('https://id.shp.ee/aB12cd'));
        $this->assertFalse(ShopeeLink::isShortLink('https://shopee.co.id/x-i.1.2'));
    }

    public function test_clean_strips_chat_punctuation(): void
    {
        $this->assertSame('https://s.shopee.co.id/abc', ShopeeLink::clean(' https://s.shopee.co.id/abc). '));
    }

    public function test_extracts_links_from_a_whatsapp_message(): void
    {
        $text = "Kak ini list yg mau dipromo minggu ini 😊\n"
            ."https://s.shopee.co.id/7fKq1xYz serum\n"
            ."https://shopee.co.id/Gamis-Rayon-i.48211.90577 \n"
            ."tumbler https://s.shopee.co.id/2Lm9Pq\n"
            ."https://id.shp.ee/aB12cd\n"
            .'https://s.shopee.co.id/8AkxQ2';

        $this->assertSame([
            'https://s.shopee.co.id/7fKq1xYz',
            'https://shopee.co.id/Gamis-Rayon-i.48211.90577',
            'https://s.shopee.co.id/2Lm9Pq',
            'https://id.shp.ee/aB12cd',
            'https://s.shopee.co.id/8AkxQ2',
        ], ShopeeLink::extract($text));
    }

    public function test_extracts_from_messy_real_world_text(): void
    {
        $text = 'Promo 12.12!!🔥https://s.shopee.co.id/AAA111🔥 dan (https://shope.ee/BBB222), '
            .'juga s.shopee.co.id/CCC333. Lihat Botol Minum di Shopee! https://id.shp.ee/DDD444?smtt=0.0.9 '
            .'<https://shopee.co.id/product/123/456?sp_atk=x&xptdk=y> '
            .'HTTPS://SHOPEE.CO.ID/Sepatu-Anak-LED-i.11.22,'
            .'https://s.shopee.co.id/EEE555https://s.shopee.co.id/FFF666';

        $this->assertSame([
            'https://s.shopee.co.id/AAA111',
            'https://shope.ee/BBB222',
            'https://s.shopee.co.id/CCC333',
            'https://id.shp.ee/DDD444?smtt=0.0.9',
            'https://shopee.co.id/product/123/456?sp_atk=x&xptdk=y',
            'https://shopee.co.id/Sepatu-Anak-LED-i.11.22',
            'https://s.shopee.co.id/EEE555',
            'https://s.shopee.co.id/FFF666',
        ], ShopeeLink::extract($text));
    }

    public function test_ignores_lookalikes_and_bare_domains(): void
    {
        $text = 'beli di shopee.co.id ya, bukan https://shopee.co.id.evil.com/x atau https://fakeshopee.co.id/y '
            .'atau email admin@shopee.co.id/z, dan https://tokopedia.com/a';

        $this->assertSame([], ShopeeLink::extract($text));
    }

    public function test_extract_removes_exact_repeats_and_respects_max(): void
    {
        $this->assertCount(1, ShopeeLink::extract('https://s.shopee.co.id/A https://s.shopee.co.id/A'));

        $many = implode(' ', array_map(fn ($i) => "https://s.shopee.co.id/L{$i}", range(1, 150)));
        $this->assertCount(100, ShopeeLink::extract($many, 100));
    }

    public function test_key_matches_on_ids_not_raw_url(): void
    {
        $this->assertSame(
            ShopeeLink::key('https://shopee.co.id/Gamis-i.5.6?utm=a'),
            ShopeeLink::key('https://shopee.co.id/product/5/6'),
        );
        $this->assertSame('url:s.shopee.co.id/abc', ShopeeLink::key('https://s.shopee.co.id/abc/'));
    }
}
