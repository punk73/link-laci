<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/** Entry point for an external free cron service (header X-Cron-Secret). */
class MaintenanceController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('app.cron_secret');
        $given = (string) $request->header('X-Cron-Secret');

        if (strlen($secret) < 16 || ! hash_equals($secret, $given)) {
            abort(404);
        }

        Artisan::call('linklaci:maintain');

        return response()->json(['ok' => true, 'result' => trim(Artisan::output())]);
    }
}
