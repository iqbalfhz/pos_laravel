<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Register>
 */
class RegisterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $registerNumber = fake()->numberBetween(1, 10);

        return [
            'store_id' => \App\Models\Store::factory(),
            'name' => 'Kasir '.$registerNumber,
            'device_id' => strtoupper(fake()->unique()->bothify('REG-???-###')),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the register is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Create register for specific store.
     */
    public function forStore(int $storeId): static
    {
        return $this->state(fn (array $attributes) => [
            'store_id' => $storeId,
        ]);
    }
}
