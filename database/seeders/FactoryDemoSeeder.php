<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Register;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Factory Demo Seeder
 *
 * Demonstrates comprehensive usage of all model factories
 * Creates a realistic POS system scenario with branches, stores, products, and sales
 */
class FactoryDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🏢 Creating branches...');

        // Create 3 main branches in major Indonesian cities
        $branches = [
            Branch::factory()->create(['name' => 'Cabang Jakarta Pusat', 'code' => 'JKP']),
            Branch::factory()->create(['name' => 'Cabang Surabaya', 'code' => 'SBY']),
            Branch::factory()->create(['name' => 'Cabang Bandung', 'code' => 'BDG']),
        ];

        $this->command->info('✅ Created '.count($branches).' branches');

        $this->command->info('🏪 Creating stores and registers...');

        foreach ($branches as $branch) {
            // Create 2-3 stores per branch
            $storeCount = rand(2, 3);
            $stores = Store::factory()
                ->count($storeCount)
                ->forBranch($branch->id)
                ->create();

            foreach ($stores as $store) {
                // Create 2-4 registers per store
                $registerCount = rand(2, 4);
                Register::factory()
                    ->count($registerCount)
                    ->forStore($store->id)
                    ->create();
            }
        }

        $totalStores = Store::count();
        $totalRegisters = Register::count();

        $this->command->info("✅ Created {$totalStores} stores and {$totalRegisters} registers");

        $this->command->info('📦 Creating products...');

        // Create 100 products with mix of weight and unit types
        $products = Product::factory()->count(100)->create();

        $this->command->info('✅ Created '.$products->count().' products');

        $this->command->info('💰 Adding products to stores with pricing...');

        $stores = Store::all();
        $storeProductCount = 0;

        foreach ($stores as $store) {
            // Each store carries 30-50 products
            $storeProducts = $products->random(rand(30, 50));

            foreach ($storeProducts as $product) {
                StoreProduct::factory()
                    ->forStoreAndProduct($store->id, $product->id)
                    ->create();
                $storeProductCount++;
            }
        }

        $this->command->info("✅ Created {$storeProductCount} store-product associations");

        $this->command->info('👥 Creating users (cashiers)...');

        // Create 15 cashiers
        $cashiers = User::factory()->count(15)->create();

        $this->command->info('✅ Created '.$cashiers->count().' cashiers');

        $this->command->info('🕐 Creating shifts and sales...');

        $shiftCount = 0;
        $saleCount = 0;

        foreach ($stores as $store) {
            $registers = $store->registers;

            // Create 3-5 shifts per register (historical data)
            foreach ($registers as $register) {
                $shiftsPerRegister = rand(3, 5);

                for ($i = 0; $i < $shiftsPerRegister; $i++) {
                    $cashier = $cashiers->random();

                    // 80% closed shifts, 20% open
                    $shift = rand(1, 100) <= 80
                        ? Shift::factory()
                            ->forStoreRegisterCashier($store->id, $register->id, $cashier->id)
                            ->closed()
                            ->create()
                        : Shift::factory()
                            ->forStoreRegisterCashier($store->id, $register->id, $cashier->id)
                            ->open()
                            ->create();

                    $shiftCount++;

                    // Create sales for closed shifts
                    if ($shift->status === 'CLOSED') {
                        // 10-30 sales per shift
                        $salesPerShift = rand(10, 30);

                        for ($j = 0; $j < $salesPerShift; $j++) {
                            // Mix of sale types
                            $rand = rand(1, 100);

                            if ($rand <= 60) {
                                // 60% regular sales
                                Sale::factory()
                                    ->forShift($shift->id, $store->id, $register->id, $cashier->id)
                                    ->completed()
                                    ->create();
                            } elseif ($rand <= 80) {
                                // 20% small amount sales
                                Sale::factory()
                                    ->forShift($shift->id, $store->id, $register->id, $cashier->id)
                                    ->smallAmount()
                                    ->create();
                            } elseif ($rand <= 90) {
                                // 10% large amount sales
                                Sale::factory()
                                    ->forShift($shift->id, $store->id, $register->id, $cashier->id)
                                    ->largeAmount()
                                    ->create();
                            } elseif ($rand <= 95) {
                                // 5% high discount sales
                                Sale::factory()
                                    ->forShift($shift->id, $store->id, $register->id, $cashier->id)
                                    ->highDiscount()
                                    ->create();
                            } else {
                                // 5% void sales
                                Sale::factory()
                                    ->forShift($shift->id, $store->id, $register->id, $cashier->id)
                                    ->void()
                                    ->create();
                            }

                            $saleCount++;
                        }
                    }
                }
            }
        }

        $this->command->info("✅ Created {$shiftCount} shifts and {$saleCount} sales");

        // Summary
        $this->command->info('');
        $this->command->info('📊 Factory Demo Seeder Summary:');
        $this->command->table(
            ['Entity', 'Count'],
            [
                ['Branches', Branch::count()],
                ['Stores', Store::count()],
                ['Registers', Register::count()],
                ['Products', Product::count()],
                ['Store Products', StoreProduct::count()],
                ['Users/Cashiers', User::count()],
                ['Shifts', Shift::count()],
                ['Sales', Sale::count()],
            ]
        );

        // Sales statistics
        $this->command->info('');
        $this->command->info('💵 Sales Statistics:');
        $this->command->table(
            ['Status', 'Count', 'Total Amount'],
            [
                [
                    'Completed',
                    Sale::where('status', 'COMPLETED')->count(),
                    'Rp '.number_format(Sale::where('status', 'COMPLETED')->sum('total_rp')),
                ],
                [
                    'Void',
                    Sale::where('status', 'VOID')->count(),
                    'Rp '.number_format(Sale::where('status', 'VOID')->sum('total_rp')),
                ],
                [
                    'Total',
                    Sale::count(),
                    'Rp '.number_format(Sale::sum('total_rp')),
                ],
            ]
        );

        $this->command->info('');
        $this->command->info('✨ Factory demo data created successfully!');
    }
}
