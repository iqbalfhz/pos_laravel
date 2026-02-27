<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Common Indonesian grocery items
        $products = [
            ['name' => 'Beras Premium', 'unit' => 'WEIGHT'],
            ['name' => 'Minyak Goreng', 'unit' => 'WEIGHT'],
            ['name' => 'Gula Pasir', 'unit' => 'WEIGHT'],
            ['name' => 'Tepung Terigu', 'unit' => 'WEIGHT'],
            ['name' => 'Kopi Bubuk', 'unit' => 'WEIGHT'],
            ['name' => 'Teh Celup', 'unit' => 'EACH'],
            ['name' => 'Susu UHT', 'unit' => 'EACH'],
            ['name' => 'Telur Ayam', 'unit' => 'EACH'],
            ['name' => 'Roti Tawar', 'unit' => 'EACH'],
            ['name' => 'Mie Instan', 'unit' => 'EACH'],
            ['name' => 'Sabun Mandi', 'unit' => 'EACH'],
            ['name' => 'Shampo', 'unit' => 'EACH'],
            ['name' => 'Pasta Gigi', 'unit' => 'EACH'],
            ['name' => 'Detergen', 'unit' => 'WEIGHT'],
            ['name' => 'Air Mineral', 'unit' => 'EACH'],
        ];

        $product = fake()->randomElement($products);

        return [
            'name' => $product['name'].' '.fake()->company(),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-???-####')),
            'barcode' => fake()->unique()->ean13(),
            'unit_type' => $product['unit'],
        ];
    }

    /**
     * Indicate that the product is measured by weight.
     */
    public function weight(): static
    {
        return $this->state(fn (array $attributes) => [
            'unit_type' => 'WEIGHT',
        ]);
    }

    /**
     * Indicate that the product is measured by unit/each.
     */
    public function each(): static
    {
        return $this->state(fn (array $attributes) => [
            'unit_type' => 'EACH',
        ]);
    }
}
