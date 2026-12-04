<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Scopes every query to the signed-in user and stamps user_id on create.
 *
 * Fails closed: an HTTP request without a user sees nothing. Only console
 * code (maintenance, merges run from jobs/commands) sees all rows, and it
 * must filter by user_id itself.
 */
trait BelongsToUser
{
    public const OWNER_SCOPE = 'owner';

    public static function bootBelongsToUser(): void
    {
        static::addGlobalScope(self::OWNER_SCOPE, function (Builder $query) {
            if (app()->runningInConsole() && ! Auth::hasUser()) {
                return;
            }
            $query->where($query->qualifyColumn('user_id'), Auth::id() ?? 0);
        });

        static::creating(function ($model) {
            if (! $model->user_id && Auth::hasUser()) {
                $model->user_id = Auth::id();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
