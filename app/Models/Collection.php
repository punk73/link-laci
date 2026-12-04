<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Collection extends Model
{
    use BelongsToUser;

    protected $fillable = ['user_id', 'name'];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
