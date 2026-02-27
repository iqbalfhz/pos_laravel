<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Register;
use App\Models\Shift;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $cashier;

    protected Shift $shift;

    protected StoreProduct $storeProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(); // Seed roles and permissions

        $store = Store::factory()->create();
        $register = Register::factory()->create(['store_id' => $store->id]);

        $this->cashier = User::factory()->create(['store_id' => $store->id]);
        $this->cashier->assignRole('cashier');

        $this->shift = Shift::factory()->create([
            'store_id' => $store->id,
            'register_id' => $register->id,
            'cashier_id' => $this->cashier->id,
            'status' => 'OPEN',
        ]);

        $this->storeProduct = StoreProduct::factory()->create([
            'store_id' => $store->id,
            'price_per_unit_rp' => 1000000,
        ]);

        Inventory::create([
            'store_product_id' => $this->storeProduct->id,
            'stock_units' => 1000,
        ]);
    }

    public function test_checkout_creates_sale_successfully()
    {
        $checkoutService = app(CheckoutService::class);

        $sale = $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                [
                    'method' => 'CASH',
                    'amount_rp' => 10000000,
                ],
            ],
        ]);

        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'total_rp' => 10000000,
            'status' => 'COMPLETED',
        ]);

        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'store_product_id' => $this->storeProduct->id,
            'qty_units' => 10,
        ]);

        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'method' => 'CASH',
            'amount_rp' => 10000000,
        ]);
    }

    public function test_checkout_reduces_inventory()
    {
        $checkoutService = app(CheckoutService::class);

        $initialStock = $this->storeProduct->inventory->stock_units;

        $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                ['method' => 'CASH', 'amount_rp' => 10000000],
            ],
        ]);

        $this->storeProduct->inventory->refresh();

        $this->assertEquals($initialStock - 10, $this->storeProduct->inventory->stock_units);
    }

    public function test_checkout_creates_stock_movement()
    {
        $checkoutService = app(CheckoutService::class);

        $sale = $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                ['method' => 'CASH', 'amount_rp' => 10000000],
            ],
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_product_id' => $this->storeProduct->id,
            'qty_units' => -10,
            'type' => 'SALE',
            'ref_table' => 'sales',
            'ref_id' => $sale->id,
        ]);
    }

    public function test_checkout_fails_with_closed_shift()
    {
        $this->shift->update(['status' => 'CLOSED']);

        $checkoutService = app(CheckoutService::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Shift is not open');

        $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                ['method' => 'CASH', 'amount_rp' => 10000000],
            ],
        ]);
    }

    public function test_checkout_fails_with_insufficient_stock()
    {
        $this->storeProduct->inventory->update(['stock_units' => 5]);

        $checkoutService = app(CheckoutService::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Insufficient stock');

        $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                ['method' => 'CASH', 'amount_rp' => 10000000],
            ],
        ]);
    }
}
