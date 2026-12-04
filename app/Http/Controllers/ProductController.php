<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Services\ProductSearch;
use App\Support\ShopeeLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /** Screen 1: the library. Later pages and searches come from the JSON API. */
    public function index(Request $request, ProductSearch $search): Response
    {
        $params = $request->only(['q', 'tab', 'sort', 'status']);

        return Inertia::render('Library', [
            'initial' => $search->run($params),
            'params' => $params,
            'total' => Product::count(),
            'partialCount' => Product::where('status', Product::STATUS_PARTIAL)->count(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Products/Create');
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data += ShopeeLink::parseIds($data['original_url']) ?? [];

        if (isset($data['shop_id'], $data['item_id'])) {
            $existing = Product::withTrashed()
                ->where('shop_id', $data['shop_id'])
                ->where('item_id', $data['item_id'])
                ->first();

            if ($existing && ! $existing->trashed()) {
                throw ValidationException::withMessages([
                    'original_url' => 'Link ini sudah tersimpan: '.$existing->displayTitle().'.',
                ]);
            }

            if ($existing) { // in the trash: bring it back with the new details
                $existing->restore();
                $existing->update(array_filter($data, fn ($v) => $v !== null));

                return redirect()->route('products.show', $existing)
                    ->with('toast', 'Produk dipulihkan dari sampah dan diperbarui');
            }
        }

        $product = Product::create($data + ['source' => 'manual']);

        return redirect()->route('products.show', $product)->with('toast', 'Link disimpan');
    }

    /** Screen 3: detail & edit. */
    public function show(Product $product): Response
    {
        Gate::authorize('view', $product);
        $product->load('tags:id,name', 'collections:id,name');

        return Inertia::render('Products/Show', ['product' => $product->toCard()]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $data = $request->validated();
        if (array_key_exists('original_url', $data) && $data['original_url'] !== $product->original_url) {
            $ids = ShopeeLink::parseIds($data['original_url']);
            if ($ids && Product::withTrashed()->whereKeyNot($product->id)
                ->where('shop_id', $ids['shop_id'])->where('item_id', $ids['item_id'])->exists()) {
                throw ValidationException::withMessages(['original_url' => 'Link ini sudah tersimpan di produk lain.']);
            }
            $data += $ids ?? ['shop_id' => null, 'item_id' => null];
        }

        $product->update($data);

        return back()->with('toast', 'Perubahan disimpan');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);
        $product->delete();

        return redirect('/')->with('toast', 'Dipindah ke sampah (bisa dipulihkan 30 hari)');
    }

    public function trash(): Response
    {
        $items = Product::onlyTrashed()->latest('deleted_at')->limit(500)->get();

        return Inertia::render('Trash', [
            'items' => $items->map->toCard()->values(),
            'days' => Product::TRASH_DAYS,
        ]);
    }

    public function restore(Product $product): RedirectResponse
    {
        Gate::authorize('restore', $product);
        $product->restore();

        return back()->with('toast', 'Produk dipulihkan');
    }

    public function forceDestroy(Product $product): RedirectResponse
    {
        Gate::authorize('forceDelete', $product);
        $product->forceDelete();

        return back()->with('toast', 'Dihapus permanen');
    }
}
