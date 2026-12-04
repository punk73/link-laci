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

    /**
     * Finds every Shopee link in messy text: WhatsApp messages, emojis, one
     * per line or several per line, with or without "https://".
     *
     * @return list<string> normalised URLs in order of appearance, exact repeats removed
     */
    public static function extract(string $text, int $max = 100): array
    {
        $pattern = '~(?<![\w@.-])'          // not inside another word, email or domain
            .'(?:https?://)?'
            .'(?:[a-z0-9-]+\.)*(?:shopee\.co\.id|shope\.ee|shp\.ee)'
            .'(?!\.?[a-z0-9-])'             // "shopee.co.id.evil.com" is not ours
            .'(/[A-Za-z0-9\-._\~:/?#\[\]@!$&()*+,;=%]*)'
            .'~i';

        preg_match_all($pattern, $text, $matches);

        // Links glued together ("…/AAAhttps://…/BBB") are split apart.
        $pieces = [];
        foreach ($matches[0] as $match) {
            array_push($pieces, ...preg_split('~(?=https?://)~i', $match, -1, PREG_SPLIT_NO_EMPTY));
        }

        $urls = [];
        foreach ($pieces as $raw) {
            $url = self::normalise($raw);
            if ($url !== null && ! in_array($url, $urls, true)) {
                $urls[] = $url;
                if (count($urls) >= $max) {
                    break;
                }
            }
        }

        return $urls;
    }

    /** https, lower-case host, no chat punctuation; null if it has no path worth keeping. */
    public static function normalise(string $raw): ?string
    {
        $raw = self::clean($raw);
        if (! preg_match('~^https?://~i', $raw)) {
            $raw = 'https://'.$raw;
        }
        $parts = parse_url($raw);
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        if (! self::isShopeeHost($host) || trim($path, '/') === '') {
            return null;
        }

        return 'https://'.$host.$path
            .(isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '');
    }

    /**
     * Identity used for duplicate checks: the product IDs when the URL has
     * them, otherwise the URL itself (short links, until they are resolved).
     */
    public static function key(string $url): string
    {
        if ($ids = self::parseIds($url)) {
            return "id:{$ids['shop_id']}:{$ids['item_id']}";
        }
        $parts = parse_url($url);

        return 'url:'.strtolower($parts['host'] ?? '').rtrim($parts['path'] ?? '', '/');
    }
}
