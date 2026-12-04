<?php

namespace App\Http\Requests;

use App\Support\ShopeeLink;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $normalisers = [
            'original_url' => fn ($v) => $this->cleanUrl($v),
            'affiliate_link' => fn ($v) => $this->cleanUrl($v),
            'image_url' => fn ($v) => $this->cleanUrl($v),
            'price' => fn ($v) => self::parseRupiah($v),
            'commission_rate' => fn ($v) => self::parsePercent($v),
            'title' => fn ($v) => $this->cleanText($v),
            'custom_title' => fn ($v) => $this->cleanText($v),
            'shop_name' => fn ($v) => $this->cleanText($v),
        ];

        // Only touch fields that were sent, so partial updates stay partial.
        $this->merge(collect($normalisers)
            ->filter(fn ($fn, $key) => $this->exists($key))
            ->map(fn ($fn, $key) => $fn($this->input($key)))
            ->all());
    }

    public function rules(): array
    {
        $shopee = function (string $attribute, mixed $value, Closure $fail) {
            if ($value !== null && ! ShopeeLink::isShopeeUrl($value)) {
                $fail('Harus link Shopee Indonesia (shopee.co.id, s.shopee.co.id, shope.ee, id.shp.ee).');
            }
        };
        $creating = $this->isMethod('post');

        return [
            'original_url' => [$creating ? 'required' : 'sometimes', 'string', 'max:2048', $shopee],
            'affiliate_link' => ['nullable', 'string', 'max:2048', $shopee],
            'title' => ['nullable', 'string', 'max:500'],
            'custom_title' => ['nullable', 'string', 'max:200'],
            'price' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'image_url' => ['nullable', 'url:https', 'max:2048'],
            'shop_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_favorite' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'original_url' => 'link',
            'affiliate_link' => 'link afiliasi',
            'title' => 'nama produk',
            'custom_title' => 'nama panggilan',
            'price' => 'harga',
            'commission_rate' => 'komisi',
            'image_url' => 'link foto',
            'shop_name' => 'nama toko',
            'notes' => 'catatan',
        ];
    }

    /** "Rp89.000", "89000", "89.000" → 89000. Empty → null. */
    public static function parseRupiah(mixed $value): mixed
    {
        if ($value === null || is_int($value)) {
            return $value;
        }
        $digits = preg_replace('/\D/', '', (string) preg_replace('/,\d{1,2}$/', '', trim((string) $value)));

        return $digits === '' ? null : (int) $digits;
    }

    /** "8%", "8,5", "8.5 %" → 8.5. Empty → null. */
    public static function parsePercent(mixed $value): mixed
    {
        if ($value === null || is_int($value) || is_float($value)) {
            return $value;
        }
        $clean = str_replace(',', '.', preg_replace('/[^\d.,]/', '', (string) $value));

        return $clean === '' ? null : (is_numeric($clean) ? (float) $clean : $value);
    }

    public static function cleanUrl(mixed $value): mixed
    {
        return is_string($value) ? (trim($value) === '' ? null : ShopeeLink::clean($value)) : $value;
    }

    public static function cleanText(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)));

        return $value === '' ? null : $value;
    }
}
