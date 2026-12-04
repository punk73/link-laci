<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductApiController extends Controller
{
    public function index(Request $request, ProductSearch $search): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        return response()->json($search->run($request->only([
            'q', 'tab', 'sort', 'status', 'page', 'collection', 'tag',
            'price_min', 'price_max', 'commission_min', 'commission_max',
        ])));
    }

    /** Called after the browser has copied/shared a link. */
    public function copied(Product $product): JsonResponse
    {
        Gate::authorize('update', $product);
        $product->increment('copy_count', 1, ['last_copied_at' => now()]);

        return response()->json(['copy_count' => $product->copy_count]);
    }

    /** Multi-select "Salin semua" counts each copied link once. */
    public function copiedMany(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer']])['ids'];
        $count = Product::whereKey($ids)->increment('copy_count', 1, ['last_copied_at' => now()]);

        return response()->json(['updated' => $count]);
    }

    public function favorite(Request $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);
        $value = $request->validate(['value' => ['required', 'boolean']])['value'];
        $product->forceFill(['is_favorite' => $value])->saveQuietly();

        return response()->json(['is_favorite' => $product->is_favorite]);
    }
}
