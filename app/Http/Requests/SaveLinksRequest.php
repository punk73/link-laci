<?php

namespace App\Http\Requests;

use App\Services\LinkBatch;
use App\Support\ShopeeLink;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class SaveLinksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $i => $item) {
            if (! is_array($item) || ! is_array($item['fields'] ?? null)) {
                continue;
            }
            $f = $item['fields'];
            foreach (['price', 'price_min', 'price_max', 'commission_amount'] as $k) {
                if (array_key_exists($k, $f)) {
                    $f[$k] = ProductRequest::parseRupiah($f[$k]);
                }
            }
            if (array_key_exists('commission_rate', $f)) {
                $f['commission_rate'] = ProductRequest::parsePercent($f['commission_rate']);
            }
            foreach (['title', 'custom_title', 'shop_name'] as $k) {
                if (array_key_exists($k, $f)) {
                    $f[$k] = ProductRequest::cleanText($f[$k]);
                }
            }
            foreach (['image_url', 'affiliate_link'] as $k) {
                if (array_key_exists($k, $f)) {
                    $f[$k] = ProductRequest::cleanUrl($f[$k]);
                }
            }
            $items[$i]['fields'] = $f;
        }

        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        $shopee = function (string $attribute, mixed $value, Closure $fail) {
            if ($value !== null && ! ShopeeLink::isShopeeUrl(ShopeeLink::normalise((string) $value))) {
                $fail('Bukan link Shopee Indonesia.');
            }
        };

        return [
            'items' => ['required', 'array', 'min:1', 'max:'.LinkBatch::MAX_LINKS],
            'items.*.url' => ['required', 'string', 'max:2048'],
            'items.*.action' => ['nullable', 'in:save,update,skip'],
            'items.*.resolved_url' => ['nullable', 'string', 'max:2048', $shopee],
            'items.*.fields' => ['nullable', 'array'],
            'items.*.fields.title' => ['nullable', 'string', 'max:500'],
            'items.*.fields.custom_title' => ['nullable', 'string', 'max:200'],
            'items.*.fields.price' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'items.*.fields.price_min' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'items.*.fields.price_max' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'items.*.fields.commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.fields.commission_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'items.*.fields.shop_name' => ['nullable', 'string', 'max:255'],
            'items.*.fields.image_url' => ['nullable', 'url:https', 'max:2048'],
            'items.*.fields.affiliate_link' => ['nullable', 'string', 'max:2048', $shopee],
            'items.*.fields.notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Belum ada link untuk disimpan.',
            'items.max' => 'Maksimal '.LinkBatch::MAX_LINKS.' link sekali simpan.',
            'items.*.fields.price.integer' => 'Harga harus angka.',
            'items.*.fields.commission_rate.*' => 'Komisi harus angka 0–100.',
            'items.*.fields.image_url.url' => 'Link foto harus diawali https://',
        ];
    }
}
