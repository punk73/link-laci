<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use BelongsToUser, HasFactory, MassPrunable, SoftDeletes;

    public const STATUS_COMPLETE = 'complete';

    public const STATUS_PARTIAL = 'partial';

    public const TRASH_DAYS = 30;

    protected $fillable = [
        'user_id', 'shop_id', 'item_id', 'original_url', 'affiliate_link', 'title', 'custom_title',
        'price', 'price_min', 'price_max', 'image_url', 'commission_rate', 'commission_amount',
        'shop_name', 'category', 'notes', 'is_favorite', 'source', 'last_synced_at',
        'copy_count', 'last_copied_at',
    ];

    protected $hidden = ['search_text'];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'item_id' => 'integer',
            'price' => 'integer',
            'price_min' => 'integer',
            'price_max' => 'integer',
            'commission_rate' => 'float',
            'commission_amount' => 'integer',
            'is_favorite' => 'boolean',
            'copy_count' => 'integer',
            'last_synced_at' => 'datetime',
            'last_copied_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->status = $product->isComplete() ? self::STATUS_COMPLETE : self::STATUS_PARTIAL;
            $tagNames = $product->exists ? $product->tags()->pluck('name')->all() : [];
            $product->search_text = $product->buildSearchText($tagNames);
        });
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function isComplete(): bool
    {
        return filled($this->title) && $this->price !== null;
    }

    public function buildSearchText(array $tagNames = []): string
    {
        return Str::lower(implode(' ', array_filter([
            $this->custom_title,
            $this->title,
            $this->shop_name,
            $this->notes,
            ...array_map(fn ($t) => '#'.$t, $tagNames),
        ])));
    }

    /** Re-index after tags change (tags are a pivot, so saving() can't see them). */
    public function refreshSearchText(): void
    {
        $this->search_text = $this->buildSearchText($this->tags()->pluck('name')->all());
        $this->saveQuietly();
    }

    /** The link people should share: the affiliate short link when we have one. */
    public function shareLink(): string
    {
        return $this->affiliate_link ?: $this->original_url;
    }

    public function displayTitle(): string
    {
        return $this->custom_title ?: ($this->title ?: Str::limit(preg_replace('#^https?://#', '', $this->original_url), 40));
    }

    /** Estimated commission per sale, in rupiah. */
    public function commissionEstimate(): ?int
    {
        if ($this->commission_amount !== null) {
            return $this->commission_amount;
        }
        if ($this->price !== null && $this->commission_rate !== null) {
            return (int) round($this->price * $this->commission_rate / 100);
        }

        return null;
    }

    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<', now()->subDays(self::TRASH_DAYS));
    }

    /** Shape sent to the frontend. */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'custom_title' => $this->custom_title,
            'display_title' => $this->displayTitle(),
            'shop_name' => $this->shop_name,
            'price' => $this->price,
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'image_url' => $this->image_url,
            'commission_rate' => $this->commission_rate,
            'commission_estimate' => $this->commissionEstimate(),
            'is_favorite' => $this->is_favorite,
            'status' => $this->status,
            'source' => $this->source,
            'link' => $this->shareLink(),
            'original_url' => $this->original_url,
            'affiliate_link' => $this->affiliate_link,
            'notes' => $this->notes,
            'copy_count' => $this->copy_count,
            'last_copied_at' => $this->last_copied_at?->toIso8601String(),
            'last_synced_at' => $this->last_synced_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'tags' => $this->relationLoaded('tags') ? $this->tags->pluck('name')->all() : [],
            'collections' => $this->relationLoaded('collections')
                ? $this->collections->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->all()
                : [],
        ];
    }
}
