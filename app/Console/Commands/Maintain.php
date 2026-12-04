<?php

namespace App\Console\Commands;

use App\Models\DeviceToken;
use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Housekeeping. There is no worker or scheduler on Render's free tier, so an
 * external cron calls POST /internal/maintenance, which runs this command.
 */
class Maintain extends Command
{
    protected $signature = 'linklaci:maintain';

    protected $description = 'Empty the 30-day trash, drop idle empty guests, prune old sessions and tokens';

    public const GUEST_IDLE_DAYS = 180;

    public function handle(): int
    {
        // Runs from an HTTP request with no user, so lift the owner scope explicitly.
        $trash = Product::withoutGlobalScope(Product::OWNER_SCOPE)->onlyTrashed()
            ->where('deleted_at', '<', now()->subDays(Product::TRASH_DAYS))
            ->forceDelete();

        $guests = User::where('is_guest', true)
            ->where(fn ($q) => $q->where('last_active_at', '<', now()->subDays(self::GUEST_IDLE_DAYS))
                ->orWhere(fn ($q) => $q->whereNull('last_active_at')
                    ->where('created_at', '<', now()->subDays(self::GUEST_IDLE_DAYS))))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('products')
                ->whereColumn('products.user_id', 'users.id'))
            ->delete();

        $tokens = DeviceToken::where('last_seen_at', '<', now()->subYears(2))->delete();

        $sessions = DB::table('sessions')
            ->where('last_activity', '<', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
            ->delete();

        $this->info("trash={$trash} guests={$guests} tokens={$tokens} sessions={$sessions}");

        return self::SUCCESS;
    }
}
