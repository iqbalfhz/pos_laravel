<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Subtotal between 20k - 500k
        $subtotal = fake()->numberBetween(20, 500) * 1000;

        // Discount 0-15% of subtotal
        $discountPercentage = fake()->randomFloat(2, 0, 0.15);
        $discount = (int) round($subtotal * $discountPercentage / 1000) * 1000;

        // Tax 10% of (subtotal - discount)
        $tax = (int) round(($subtotal - $discount) * 0.10 / 1000) * 1000;

        // Total = subtotal - discount + tax
        $total = $subtotal - $discount + $tax;

        // Generate unique invoice number
        $invoiceNo = 'INV-'.date('Y').'-'.str_pad(fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT);

        return [
            'store_id' => \App\Models\Store::factory(),
            'register_id' => \App\Models\Register::factory(),
            'shift_id' => \App\Models\Shift::factory(),
            'cashier_id' => \App\Models\User::factory(),
            'invoice_no' => $invoiceNo,
            'status' => 'COMPLETED',
            'subtotal_rp' => $subtotal,
            'discount_rp' => $discount,
            'tax_rp' => $tax,
            'total_rp' => $total,
        ];
    }

    /**
     * Indicate that the sale is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'COMPLETED',
        ]);
    }

    /**
     * Indicate that the sale is voided.
     */
    public function void(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'VOID',
        ]);
    }

    /**
     * Indicate that the sale is refunded.
     */
    public function refunded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'REFUNDED',
        ]);
    }

    /**
     * Create sale with no discount.
     */
    public function noDiscount(): static
    {
        return $this->state(function (array $attributes) {
            $subtotal = $attributes['subtotal_rp'];
            $tax = (int) round($subtotal * 0.10 / 1000) * 1000;
            $total = $subtotal + $tax;

            return [
                'discount_rp' => 0,
                'tax_rp' => $tax,
                'total_rp' => $total,
            ];
        });
    }

    /**
     * Create sale with high discount.
     */
    public function highDiscount(): static
    {
        return $this->state(function (array $attributes) {
            $subtotal = $attributes['subtotal_rp'];
            $discountPercentage = fake()->randomFloat(2, 0.20, 0.50);
            $discount = (int) round($subtotal * $discountPercentage / 1000) * 1000;
            $tax = (int) round(($subtotal - $discount) * 0.10 / 1000) * 1000;
            $total = $subtotal - $discount + $tax;

            return [
                'discount_rp' => $discount,
                'tax_rp' => $tax,
                'total_rp' => $total,
            ];
        });
    }

    /**
     * Create sale with small amount.
     */
    public function smallAmount(): static
    {
        return $this->state(function (array $attributes) {
            $subtotal = fake()->numberBetween(10, 50) * 1000;
            $discount = 0;
            $tax = (int) round($subtotal * 0.10 / 1000) * 1000;
            $total = $subtotal + $tax;

            return [
                'subtotal_rp' => $subtotal,
                'discount_rp' => $discount,
                'tax_rp' => $tax,
                'total_rp' => $total,
            ];
        });
    }

    /**
     * Create sale with large amount.
     */
    public function largeAmount(): static
    {
        return $this->state(function (array $attributes) {
            $subtotal = fake()->numberBetween(500, 2000) * 1000;
            $discountPercentage = fake()->randomFloat(2, 0, 0.10);
            $discount = (int) round($subtotal * $discountPercentage / 1000) * 1000;
            $tax = (int) round(($subtotal - $discount) * 0.10 / 1000) * 1000;
            $total = $subtotal - $discount + $tax;

            return [
                'subtotal_rp' => $subtotal,
                'discount_rp' => $discount,
                'tax_rp' => $tax,
                'total_rp' => $total,
            ];
        });
    }

    /**
     * Create sale for specific shift.
     */
    public function forShift(int $shiftId, int $storeId, int $registerId, int $cashierId): static
    {
        return $this->state(fn (array $attributes) => [
            'shift_id' => $shiftId,
            'store_id' => $storeId,
            'register_id' => $registerId,
            'cashier_id' => $cashierId,
        ]);
    }
}
