<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Register;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Comprehensive examples showing how to use all model factories
 * This test demonstrates various factory usage patterns and states
 */
class FactoryExamplesTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_branch_with_default_data()
    {
        $branch = Branch::factory()->create();

        $this->assertNotNull($branch->name);
        $this->assertMatchesRegularExpression('/^[A-Z]{3}$/', $branch->code);
        $this->assertTrue($branch->is_active);
    }

    /** @test */
    public function it_can_create_inactive_branch()
    {
        $branch = Branch::factory()->inactive()->create();

        $this->assertFalse($branch->is_active);
    }

    /** @test */
    public function it_can_create_store_with_branch()
    {
        $branch = Branch::factory()->create(['name' => 'Cabang Jakarta']);
        $store = Store::factory()->forBranch($branch->id)->create();

        $this->assertEquals($branch->id, $store->branch_id);
        $this->assertEquals('Cabang Jakarta', $store->branch->name);
    }

    /** @test */
    public function it_can_create_complete_store_hierarchy()
    {
        // Create a complete branch with stores and registers
        $branch = Branch::factory()
            ->has(Store::factory()->count(3), 'stores')
            ->create();

        $this->assertCount(3, $branch->stores);
    }

    /** @test */
    public function it_can_create_register_for_store()
    {
        $store = Store::factory()->create();
        $register = Register::factory()->forStore($store->id)->create();

        $this->assertEquals($store->id, $register->store_id);
        $this->assertMatchesRegularExpression('/^REG-[A-Z]{3}-\d{3}$/', $register->device_id);
    }

    /** @test */
    public function it_can_create_products_with_different_unit_types()
    {
        $weightProduct = Product::factory()->weight()->create();
        $eachProduct = Product::factory()->each()->create();

        $this->assertEquals('WEIGHT', $weightProduct->unit_type);
        $this->assertEquals('EACH', $eachProduct->unit_type);
    }

    /** @test */
    public function it_can_create_store_products_with_pricing()
    {
        $storeProduct = StoreProduct::factory()->create();

        $this->assertGreaterThan(0, $storeProduct->price_per_unit_rp);
        $this->assertGreaterThan(0, $storeProduct->cost_per_unit_rp);
        $this->assertGreaterThan($storeProduct->cost_per_unit_rp, $storeProduct->price_per_unit_rp);
    }

    /** @test */
    public function it_can_create_store_products_with_different_price_ranges()
    {
        $lowPrice = StoreProduct::factory()->lowPrice()->create();
        $highPrice = StoreProduct::factory()->highPrice()->create();

        $this->assertLessThan($highPrice->price_per_unit_rp, $lowPrice->price_per_unit_rp);
    }

    /** @test */
    public function it_can_create_open_shift()
    {
        $shift = Shift::factory()->open()->create();

        $this->assertEquals('OPEN', $shift->status);
        $this->assertNull($shift->closed_at);
        $this->assertNull($shift->closing_cash_rp);
    }

    /** @test */
    public function it_can_create_closed_shift()
    {
        $shift = Shift::factory()->closed()->create();

        $this->assertEquals('CLOSED', $shift->status);
        $this->assertNotNull($shift->closed_at);
        $this->assertNotNull($shift->closing_cash_rp);
        $this->assertNotNull($shift->expected_cash_rp);
    }

    /** @test */
    public function it_can_create_shift_with_cash_shortage()
    {
        $shift = Shift::factory()->withShortage()->create();

        $this->assertEquals('CLOSED', $shift->status);
        $this->assertLessThan(0, $shift->difference_rp);
    }

    /** @test */
    public function it_can_create_shift_with_cash_overage()
    {
        $shift = Shift::factory()->withOverage()->create();

        $this->assertEquals('CLOSED', $shift->status);
        $this->assertGreaterThan(0, $shift->difference_rp);
    }

    /** @test */
    public function it_can_create_completed_sale()
    {
        $sale = Sale::factory()->completed()->create();

        $this->assertEquals('COMPLETED', $sale->status);
        $this->assertMatchesRegularExpression('/^INV-\d{4}-\d{5}$/', $sale->invoice_no);
        $this->assertEquals(
            $sale->subtotal_rp - $sale->discount_rp + $sale->tax_rp,
            $sale->total_rp
        );
    }

    /** @test */
    public function it_can_create_void_sale()
    {
        $sale = Sale::factory()->void()->create();

        $this->assertEquals('VOID', $sale->status);
    }

    /** @test */
    public function it_can_create_sale_with_different_amounts()
    {
        $smallSale = Sale::factory()->smallAmount()->create();
        $largeSale = Sale::factory()->largeAmount()->create();

        $this->assertLessThan($largeSale->total_rp, $smallSale->total_rp);
    }

    /** @test */
    public function it_can_create_sale_with_no_discount()
    {
        $sale = Sale::factory()->noDiscount()->create();

        $this->assertEquals(0, $sale->discount_rp);
    }

    /** @test */
    public function it_can_create_sale_with_high_discount()
    {
        $sale = Sale::factory()->highDiscount()->create();

        $this->assertGreaterThanOrEqual($sale->subtotal_rp * 0.20, $sale->discount_rp);
    }

    /** @test */
    public function it_can_create_complete_sale_scenario()
    {
        // Create a complete scenario: Branch -> Store -> Register -> Shift -> Sales
        $branch = Branch::factory()->create();
        $store = Store::factory()->forBranch($branch->id)->create();
        $register = Register::factory()->forStore($store->id)->create();
        $cashier = User::factory()->create();

        $shift = Shift::factory()
            ->forStoreRegisterCashier($store->id, $register->id, $cashier->id)
            ->open()
            ->create();

        $sale = Sale::factory()
            ->forShift($shift->id, $store->id, $register->id, $cashier->id)
            ->completed()
            ->create();

        $this->assertEquals($shift->id, $sale->shift_id);
        $this->assertEquals($store->id, $sale->store_id);
        $this->assertEquals($register->id, $sale->register_id);
        $this->assertEquals($cashier->id, $sale->cashier_id);
    }

    /** @test */
    public function it_can_create_multiple_products_for_store()
    {
        $store = Store::factory()->create();

        // Create 10 products with pricing for this store
        $products = Product::factory()
            ->count(10)
            ->create();

        foreach ($products as $product) {
            StoreProduct::factory()
                ->forStoreAndProduct($store->id, $product->id)
                ->create();
        }

        $this->assertCount(10, $store->storeProducts);
    }

    /** @test */
    public function it_can_create_realistic_pos_daily_scenario()
    {
        // Setup: 1 Branch, 2 Stores, 3 Registers each
        $branch = Branch::factory()->create(['name' => 'Cabang Jakarta Pusat']);

        $stores = Store::factory()
            ->count(2)
            ->forBranch($branch->id)
            ->create();

        foreach ($stores as $store) {
            // Create 3 registers per store
            Register::factory()
                ->count(3)
                ->forStore($store->id)
                ->create();

            // Create 20 products for each store
            $products = Product::factory()->count(20)->create();
            foreach ($products as $product) {
                StoreProduct::factory()
                    ->forStoreAndProduct($store->id, $product->id)
                    ->create();
            }

            // Create 3 cashiers
            $cashiers = User::factory()->count(3)->create();

            // Create shifts and sales for each cashier
            foreach ($cashiers as $index => $cashier) {
                $register = $store->registers[$index];

                // Morning shift
                $shift = Shift::factory()
                    ->forStoreRegisterCashier($store->id, $register->id, $cashier->id)
                    ->closed()
                    ->create();

                // Create 10-20 sales for this shift
                Sale::factory()
                    ->count(rand(10, 20))
                    ->forShift($shift->id, $store->id, $register->id, $cashier->id)
                    ->completed()
                    ->create();
            }
        }

        $this->assertEquals(2, $branch->stores->count());
        $this->assertGreaterThan(0, Sale::count());
    }
}
