<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveLinksRequest;
use App\Services\LinkBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LinkBatchController extends Controller
{
    /** Screen 2: "Tempel banyak link". ?text= pre-fills it (e.g. from a share sheet). */
    public function create(Request $request): Response
    {
        return Inertia::render('Products/Paste', [
            'prefill' => mb_substr((string) $request->query('text', ''), 0, 20000),
            'maxLinks' => LinkBatch::MAX_LINKS,
        ]);
    }

    /** "Deteksi link": extract links and flag duplicates, without saving. */
    public function preview(Request $request, LinkBatch $batch): JsonResponse
    {
        $text = $request->validate(['text' => ['required', 'string', 'max:20000']])['text'];

        return response()->json($batch->preview($text));
    }

    /** "Simpan N link". Incomplete rows are saved too and marked partial. */
    public function store(SaveLinksRequest $request, LinkBatch $batch): RedirectResponse
    {
        $r = $batch->save($request->validated('items'));

        $parts = array_filter([
            $r['created'] ? "{$r['created']} link disimpan" : null,
            $r['updated'] ? "{$r['updated']} diperbarui" : null,
            $r['restored'] ? "{$r['restored']} dipulihkan" : null,
            $r['skipped'] ? "{$r['skipped']} dilewati" : null,
        ]);

        return redirect('/')->with('toast', $parts ? implode(' · ', $parts) : 'Tidak ada yang disimpan');
    }
}
