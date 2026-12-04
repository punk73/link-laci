<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'email', 'google_id', 'avatar_url', 'is_guest',
        'shopee_app_id', 'shopee_secret', 'last_active_at',
    ];

    protected $hidden = ['shopee_app_id', 'shopee_secret', 'remember_token'];

    protected function casts(): array
    {
        return [
            'is_guest' => 'boolean',
            'shopee_app_id' => 'encrypted',
            'shopee_secret' => 'encrypted',
            'last_active_at' => 'datetime',
        ];
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function collections(): HasMany
    {
        return $this->hasMany(Collection::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function hasShopeeCredentials(): bool
    {
        return filled($this->shopee_app_id) && filled($this->shopee_secret);
    }

    /** The table has no remember_token column; device tokens do that job. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /** No passwords: guests and Google accounts only. */
    public function getAuthPassword(): string
    {
        return '';
    }
}
