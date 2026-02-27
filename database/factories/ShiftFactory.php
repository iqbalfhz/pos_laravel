<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shift>
 */
class ShiftFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $openedAt = fake()->dateTimeBetween('-7 days', 'now');
        $openingCash = fake()->numberBetween(10, 50) * 10000; // 100k - 500k

        return [
            'store_id' => \App\Models\Store::factory(),
            'register_id' => \App\Models\Register::factory(),
            'cashier_id' => \App\Models\User::factory(),
            'status' => 'OPEN',
            'opening_cash_rp' => $openingCash,
            'closing_cash_rp' => null,
            'expected_cash_rp' => null,
            'difference_rp' => null,
            'opened_at' => $openedAt,
            'closed_at' => null,
        ];
    }

    /**
     * Indicate that the shift is closed.
     */
    public function closed(): static
    {
        return $this->state(function (array $attributes) {
            $openedAt = $attributes['opened_at'];
            $closedAt = fake()->dateTimeBetween($openedAt, '+8 hours');

            // Simulate sales during shift: 500k - 5M
            $salesAmount = fake()->numberBetween(50, 500) * 10000;
            $expectedCash = $attributes['opening_cash_rp'] + $salesAmount;

            // Actual cash might differ slightly (-50k to +20k)
            $difference = fake()->numberBetween(-5, 2) * 10000;
            $actualCash = $expectedCash + $difference;

            return [
                'status' => 'CLOSED',
                'closing_cash_rp' => $actualCash,
                'expected_cash_rp' => $expectedCash,
                'difference_rp' => $difference,
                'closed_at' => $closedAt,
            ];
        });
    }

    /**
     * Indicate that the shift is open.
     */
    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'OPEN',
            'closing_cash_rp' => null,
            'expected_cash_rp' => null,
            'difference_rp' => null,
            'closed_at' => null,
        ]);
    }

    /**
     * Create shift with cash shortage.
     */
    public function withShortage(): static
    {
        return $this->closed()->state(function (array $attributes) {
            $shortage = fake()->numberBetween(-20, -5) * 10000; // -200k to -50k shortage

            return [
                'difference_rp' => $shortage,
                'closing_cash_rp' => $attributes['expected_cash_rp'] + $shortage,
            ];
        });
    }

    /**
     * Create shift with cash overage.
     */
    public function withOverage(): static
    {
        return $this->closed()->state(function (array $attributes) {
            $overage = fake()->numberBetween(5, 20) * 10000; // 50k to 200k overage

            return [
                'difference_rp' => $overage,
                'closing_cash_rp' => $attributes['expected_cash_rp'] + $overage,
            ];
        });
    }

    /**
     * Create shift for specific store, register, and cashier.
     */
    public function forStoreRegisterCashier(int $storeId, int $registerId, int $cashierId): static
    {
        return $this->state(fn (array $attributes) => [
            'store_id' => $storeId,
            'register_id' => $registerId,
            'cashier_id' => $cashierId,
        ]);
    }
}
