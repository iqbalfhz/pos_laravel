<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StoreProduct>
 */
class StoreProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Cost between 10,000 - 200,000 rupiah
        $costPerUnit = fake()->numberBetween(10, 200) * 1000;

        // Price with 20-50% markup
        $markup = fake()->randomFloat(2, 1.2, 1.5);
        $pricePerUnit = (int) round($costPerUnit * $markup / 1000) * 1000;

        return [
            'store_id' => \App\Models\Store::factory(),
            'product_id' => \App\Models\Product::factory(),
            'price_per_unit_rp' => $pricePerUnit,
            'cost_per_unit_rp' => $costPerUnit,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the store product is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Create store product with low price range.
     */
    public function lowPrice(): static
    {
        return $this->state(function (array $attributes) {
            $costPerUnit = fake()->numberBetween(10, 50) * 1000;
            $markup = fake()->randomFloat(2, 1.2, 1.5);
            $pricePerUnit = (int) round($costPerUnit * $markup / 1000) * 1000;

            return [
                'cost_per_unit_rp' => $costPerUnit,
                'price_per_unit_rp' => $pricePerUnit,
            ];
        });
    }

    /**
     * Create store product with high price range.
     */
    public function highPrice(): static
    {
        return $this->state(function (array $attributes) {
            $costPerUnit = fake()->numberBetween(200, 500) * 1000;
            $markup = fake()->randomFloat(2, 1.2, 1.5);
            $pricePerUnit = (int) round($costPerUnit * $markup / 1000) * 1000;

            return [
                'cost_per_unit_rp' => $costPerUnit,
                'price_per_unit_rp' => $pricePerUnit,
            ];
        });
    }

    /**
     * Create store product for specific store and product.
     */
    public function forStoreAndProduct(int $storeId, int $productId): static
    {
        return $this->state(fn (array $attributes) => [
            'store_id' => $storeId,
            'product_id' => $productId,
        ]);
    }
}
