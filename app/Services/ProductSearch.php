<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Library listing: search, tabs, filters and sort. Always runs under the
 * owner global scope, so it only ever sees the signed-in user's products.
 */
class ProductSearch
{
    public const PER_PAGE = 30;

    public const TABS = ['semua', 'favorit', 'sering', 'terbaru'];

    public const SORTS = ['newest', 'most_copied', 'recent_copied', 'commission', 'price_low'];

    /** Fuzzy match threshold for pg_trgm word_similarity (0..1). */
    private const SIMILARITY = 0.35;

    /**
     * @param  array<string,mixed>  $params
     * @return array{items: array<int,array>, has_more: bool, page: int}
     */
    public function run(array $params): array
    {
        $page = max(1, (int) ($params['page'] ?? 1));
        $rows = $this->query($params)
            ->with('tags:id,name')
            ->forPage($page, self::PER_PAGE)
            ->limit(self::PER_PAGE + 1)
            ->get();

        return [
            'items' => $rows->take(self::PER_PAGE)->map->toCard()->values()->all(),
            'has_more' => $rows->count() > self::PER_PAGE,
            'page' => $page,
        ];
    }

    public function query(array $params): Builder
    {
        $q = Str::lower(trim((string) ($params['q'] ?? '')));
        $q = Str::limit(preg_replace('/\s+/', ' ', $q), 100, '');
        $tab = in_array($params['tab'] ?? null, self::TABS, true) ? $params['tab'] : 'semua';
        $sort = in_array($params['sort'] ?? null, self::SORTS, true) ? $params['sort'] : 'newest';

        $query = Product::query();

        if ($q !== '') {
            $this->applySearch($query, $q);
        }

        match ($tab) {
            'favorit' => $query->where('is_favorite', true),
            'sering' => $query->where('copy_count', '>', 0),
            default => null,
        };

        if (($params['status'] ?? null) === 'partial') {
            $query->where('status', Product::STATUS_PARTIAL);
        }
        if ($id = (int) ($params['collection'] ?? 0)) {
            $query->whereHas('collections', fn ($c) => $c->whereKey($id));
        }
        if ($id = (int) ($params['tag'] ?? 0)) {
            $query->whereHas('tags', fn ($t) => $t->whereKey($id));
        }
        foreach (['price_min' => ['price', '>='], 'price_max' => ['price', '<='],
            'commission_min' => ['commission_rate', '>='], 'commission_max' => ['commission_rate', '<=']] as $param => [$col, $op]) {
            if (isset($params[$param]) && is_numeric($params[$param])) {
                $query->where($col, $op, $params[$param]);
            }
        }

        // Tabs with their own meaning pin the order; otherwise the chosen sort applies.
        $sort = match ($tab) {
            'sering' => 'most_copied',
            'terbaru' => 'newest',
            default => $sort,
        };

        if ($q !== '' && $sort === 'newest' && $tab !== 'terbaru' && DB::getDriverName() === 'pgsql') {
            $query->orderByRaw('word_similarity(?, search_text) DESC', [$q]);
        }

        match ($sort) {
            'most_copied' => $query->orderByDesc('copy_count')->orderByDesc('last_copied_at'),
            'recent_copied' => $query->orderByRaw('last_copied_at IS NULL')->orderByDesc('last_copied_at'),
            'commission' => $query->orderByRaw('commission_rate IS NULL')->orderByDesc('commission_rate'),
            'price_low' => $query->orderByRaw('price IS NULL')->orderBy('price'),
            default => null,
        };

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    private function applySearch(Builder $query, string $q): void
    {
        $like = '%'.addcslashes($q, '\\%_').'%';

        $query->where(function (Builder $w) use ($q, $like) {
            $w->whereRaw("search_text LIKE ? ESCAPE '\\'", [$like]);

            if (DB::getDriverName() === 'pgsql') {
                // Typo-tolerant: "niacinmide" still finds "niacinamide".
                $w->orWhereRaw('word_similarity(?, search_text) >= ?', [$q, self::SIMILARITY]);
            } else {
                // Without trigrams, at least match every word in any order.
                $words = array_filter(explode(' ', $q));
                if (count($words) > 1) {
                    $w->orWhere(function (Builder $all) use ($words) {
                        foreach ($words as $word) {
                            $all->whereRaw("search_text LIKE ? ESCAPE '\\'", ['%'.addcslashes($word, '\\%_').'%']);
                        }
                    });
                }
            }
        });
    }
}
