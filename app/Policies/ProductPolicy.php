<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/** Second line of defence behind the owner global scope. */
class ProductPolicy
{
    private function owns(User $user, Product $product): bool
    {
        return $product->user_id === $user->id;
    }

    public function view(User $user, Product $product): bool
    {
        return $this->owns($user, $product);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->owns($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->owns($user, $product);
    }

    public function restore(User $user, Product $product): bool
    {
        return $this->owns($user, $product);
    }

    public function forceDelete(User $user, Product $product): bool
    {
        return $this->owns($user, $product);
    }
}
