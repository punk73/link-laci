<?php

namespace App\Support;

/**
 * Recognises Shopee Indonesia links and pulls shop/item IDs out of them.
 */
class ShopeeLink
{
    /** Hosts we accept, matched exactly or as a parent domain. */
    public const HOSTS = ['shopee.co.id', 'shope.ee', 'shp.ee'];

    public static function isShopeeUrl(?string $url): bool
    {
        if (! is_string($url) || $url === '') {
            return false;
        }
        $parts = parse_url(trim($url));
        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }

        return self::isShopeeHost($parts['host'] ?? null);
    }

    public static function isShopeeHost(?string $host): bool
    {
        if (! $host) {
            return false;
        }
        $host = strtolower(rtrim($host, '.'));
        foreach (self::HOSTS as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }

    /** A short link has no IDs in it and must be resolved by following redirects. */
    public static function isShortLink(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host === 's.shopee.co.id' || $host === 'shope.ee' || str_ends_with($host, 'shp.ee');
    }

    /**
     * @return array{shop_id:int,item_id:int}|null
     */
    public static function parseIds(?string $url): ?array
    {
        if (! self::isShopeeUrl($url)) {
            return null;
        }
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));

        $patterns = [
            '~[-/.]i\.(\d+)\.(\d+)(?:$|[/?#.])~', // /Nama-Produk-i.{shopId}.{itemId}
            '~/product/(\d+)/(\d+)(?:$|[/?#])~',  // /product/{shopId}/{itemId}
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $path, $m)) {
                return ['shop_id' => (int) $m[1], 'item_id' => (int) $m[2]];
            }
        }

        return null;
    }

    /** Strips punctuation that sticks to links pasted from chat messages. */
    public static function clean(string $url): string
    {
        return rtrim(trim($url), ".,;:!?)]}>\"'");
    }
}
