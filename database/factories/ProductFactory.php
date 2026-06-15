<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // 没传 category 时自动建一个 / auto-create a category if none given
            'category_id' => Category::factory(),
            'name' => ucwords(fake()->words(3, true)),
            'sku' => strtoupper(Str::random(3)).'-'.fake()->unique()->numberBetween(10000, 99999),
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 1, 2000),          // 1.00 ~ 2000.00
            'stock_quantity' => fake()->numberBetween(0, 500),
            'is_active' => fake()->boolean(85),                   // 85% 启用 / 85% active
        ];
    }

    /**
     * 缺货状态 / out-of-stock state.
     */
    public function outOfStock(): static
    {
        return $this->state(fn () => ['stock_quantity' => 0]);
    }

    /**
     * 停用状态 / inactive state.
     */
    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
