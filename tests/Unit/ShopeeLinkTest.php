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
}
