<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Store>
 */
class StoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $areas = ['Pusat', 'Utara', 'Selatan', 'Timur', 'Barat', 'Mall', 'Plaza', 'Ruko'];
        $area = fake()->randomElement($areas);

        return [
            'branch_id' => \App\Models\Branch::factory(),
            'name' => 'Toko '.$area,
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'address' => fake()->streetAddress().', '.fake()->city(),
            'phone' => fake()->numerify('021-########'),
            'receipt_header' => fake()->company()."\n".fake()->catchPhrase(),
            'receipt_footer' => "Terima kasih atas kunjungan Anda\nSelamat berbelanja kembali",
            'logo_path' => null,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the store is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Create store with specific branch.
     */
    public function forBranch(int $branchId): static
    {
        return $this->state(fn (array $attributes) => [
            'branch_id' => $branchId,
        ]);
    }
}
