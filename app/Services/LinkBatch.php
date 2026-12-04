<?php

namespace App\Services;

use App\Models\Product;
use App\Support\ShopeeLink;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Bulk paste: turns messy text into preview rows, and saves the rows the
 * user kept. Duplicates are matched on shop_id + item_id (or the URL itself
 * for short links that have not been resolved yet), both within the batch
 * and against the user's saved products, including the trash.
 */
class LinkBatch
{
    public const MAX_LINKS = 100;

    /** Fields a row may carry (typed by hand now, filled by enrichment in Phase 4). */
    public const FIELDS = [
        'title', 'custom_title', 'price', 'price_min', 'price_max', 'commission_rate',
        'commission_amount', 'shop_name', 'image_url', 'affiliate_link', 'notes',
    ];

    /**
     * @return array{rows: list<array>, found: int, merged: int, truncated: bool}
     */
    public function preview(string $text): array
    {
        $urls = ShopeeLink::extract($text, self::MAX_LINKS + 1);
        $truncated = count($urls) > self::MAX_LINKS;
        $urls = array_slice($urls, 0, self::MAX_LINKS);

        $rows = [];
        $merged = 0;
        foreach ($urls as $url) {
            $key = ShopeeLink::key($url);
            if (isset($rows[$key])) {
                $merged++; // same product pasted twice in this batch

                continue;
            }
            $ids = ShopeeLink::parseIds($url);
            $rows[$key] = [
                'url' => $url,
                'key' => $key,
                'shop_id' => $ids['shop_id'] ?? null,
                'item_id' => $ids['item_id'] ?? null,
                'is_short' => ShopeeLink::isShortLink($url),
                'existing' => null,
            ];
        }

        $existing = $this->existingByKey(array_column($rows, 'url'));
        foreach ($rows as $key => &$row) {
            if ($product = $existing[$key] ?? null) {
                $row['existing'] = [
                    ...$product->toCard(),
                    'trashed' => $product->trashed(),
                ];
            }
        }
        unset($row);

        return [
            'rows' => array_values($rows),
            'found' => count($urls),
            'merged' => $merged,
            'truncated' => $truncated,
        ];
    }

    /**
     * @param  list<array{url:string, action?:string, resolved_url?:string|null, fields?:array}>  $items
     * @return array{created:int, updated:int, restored:int, skipped:int, ids:list<int>}
     */
    public function save(array $items): array
    {
        $result = ['created' => 0, 'updated' => 0, 'restored' => 0, 'skipped' => 0, 'ids' => []];

        DB::transaction(function () use ($items, &$result) {
            $prepared = [];
            foreach ($items as $item) {
                $url = ShopeeLink::normalise((string) ($item['url'] ?? ''));
                if ($url === null) {
                    $result['skipped']++;

                    continue;
                }
                // Enrichment may have resolved a short link to its product URL.
                $resolved = isset($item['resolved_url']) ? ShopeeLink::normalise((string) $item['resolved_url']) : null;
                $idSource = $resolved && ShopeeLink::parseIds($resolved) ? $resolved : $url;

                $prepared[] = [
                    'url' => $url,
                    'key' => ShopeeLink::key($idSource),
                    'ids' => ShopeeLink::parseIds($idSource),
                    'action' => $item['action'] ?? 'save',
                    'fields' => array_intersect_key($item['fields'] ?? [], array_flip(self::FIELDS)),
                ];
            }

            $existing = $this->existingByKey(array_column($prepared, 'url'), array_column($prepared, 'ids'));
            $seen = [];

            foreach ($prepared as $row) {
                if (isset($seen[$row['key']]) || $row['action'] === 'skip') {
                    $result['skipped']++;

                    continue;
                }
                $seen[$row['key']] = true;
                $fields = array_filter($row['fields'], fn ($v) => $v !== null && $v !== '');
                if (isset($fields['affiliate_link'])) {
                    $fields['affiliate_link'] = ShopeeLink::normalise($fields['affiliate_link']) ?? $fields['affiliate_link'];
                }

                $product = $existing[$row['key']] ?? null;
                if ($product) {
                    if ($product->trashed()) {
                        $product->restore();
                        $product->fill($fields)->save();
                        $result['restored']++;
                        $result['ids'][] = $product->id;
                    } elseif ($row['action'] === 'update') {
                        $product->fill($fields)->save();
                        $result['updated']++;
                        $result['ids'][] = $product->id;
                    } else {
                        $result['skipped']++; // never a second copy
                    }

                    continue;
                }

                try {
                    $product = DB::transaction(fn () => Product::create([
                        ...$fields,
                        'original_url' => $row['url'],
                        'shop_id' => $row['ids']['shop_id'] ?? null,
                        'item_id' => $row['ids']['item_id'] ?? null,
                        'source' => 'manual',
                    ]));
                    $result['created']++;
                    $result['ids'][] = $product->id;
                } catch (UniqueConstraintViolationException) {
                    $result['skipped']++; // saved meanwhile from another tab
                }
            }
        });

        return $result;
    }

    /**
     * Saved products (trash included) that match the given URLs, keyed like ShopeeLink::key().
     *
     * @param  list<string>  $urls
     * @param  list<array|null>  $idsOverride  per-URL IDs to use instead of parsing the URL
     * @return array<string, Product>
     */
    private function existingByKey(array $urls, array $idsOverride = []): array
    {
        $pairs = [];
        $plain = [];
        foreach ($urls as $i => $url) {
            $ids = $idsOverride[$i] ?? ShopeeLink::parseIds($url);
            if ($ids) {
                $pairs["id:{$ids['shop_id']}:{$ids['item_id']}"] = $ids;
            } else {
                $plain[ShopeeLink::key($url)] = $url;
            }
        }
        if (! $pairs && ! $plain) {
            return [];
        }

        $candidates = [];
        foreach ($plain as $url) {
            $candidates[] = $url;
            $candidates[] = strtok($url, '?'); // same short link, different tracking query
        }

        /** @var Collection<int, Product> $found */
        $found = Product::withTrashed()
            ->where(function ($q) use ($pairs, $candidates) {
                foreach ($pairs as $ids) {
                    $q->orWhere(fn ($w) => $w->where('shop_id', $ids['shop_id'])->where('item_id', $ids['item_id']));
                }
                if ($candidates) {
                    $q->orWhereIn('original_url', $candidates)->orWhereIn('affiliate_link', $candidates);
                }
            })
            ->get();

        $byKey = [];
        foreach ($found as $product) {
            if ($product->shop_id && $product->item_id) {
                $byKey["id:{$product->shop_id}:{$product->item_id}"] = $product;
            }
            foreach ([$product->original_url, $product->affiliate_link] as $link) {
                if ($link && ! ShopeeLink::parseIds($link)) {
                    $byKey[ShopeeLink::key(ShopeeLink::normalise($link) ?? $link)] ??= $product;
                }
            }
        }

        return $byKey;
    }
}
