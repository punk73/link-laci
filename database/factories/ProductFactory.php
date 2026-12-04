<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $shopId = fake()->numberBetween(10_000, 999_999_999);
        $itemId = fake()->unique()->numberBetween(1_000_000, 99_999_999_999);

        return [
            'user_id' => User::factory(),
            'shop_id' => $shopId,
            'item_id' => $itemId,
            'original_url' => "https://shopee.co.id/product/{$shopId}/{$itemId}",
            'affiliate_link' => 'https://s.shopee.co.id/'.fake()->bothify('??##??##'),
            'title' => ucfirst(fake()->words(4, true)),
            'price' => fake()->numberBetween(10, 500) * 1000,
            'commission_rate' => fake()->randomElement([3, 5, 6.5, 8, 10]),
            'shop_name' => fake()->company(),
            'source' => 'manual',
        ];
    }

    public function partial(): static
    {
        return $this->state(fn () => ['title' => null, 'price' => null, 'commission_rate' => null, 'shop_name' => null]);
    }
}
