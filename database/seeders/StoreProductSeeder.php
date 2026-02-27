<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProduct;
use Illuminate\Database\Seeder;

class StoreProductSeeder extends Seeder
{
    public function run(): void
    {
        $stores = Store::all();
        $products = Product::all();

        foreach ($stores as $store) {
            foreach ($products as $product) {
                // Create store product with pricing
                $storeProduct = StoreProduct::create([
                    'store_id' => $store->id,
                    'product_id' => $product->id,
                    'price_per_unit_rp' => $this->getPrice($product, $store),
                    'cost_per_unit_rp' => $this->getCost($product, $store),
                    'is_active' => true,
                ]);

                // Create inventory with initial stock
                Inventory::create([
                    'store_product_id' => $storeProduct->id,
                    'stock_units' => $this->getInitialStock($product),
                ]);
            }
        }
    }

    private function getPrice(Product $product, Store $store): int
    {
        // Weight-based: price per gram
        if ($product->unit_type === 'WEIGHT') {
            return match ($product->sku) {
                'GOLD-24K' => 1_100_000, // Rp 1,100,000/gram
                'GOLD-22K' => 1_000_000, // Rp 1,000,000/gram
                'GOLD-18K' => 850_000,   // Rp 850,000/gram
                'SILVER-925' => 15_000,  // Rp 15,000/gram
                default => 1_000_000,
            };
        }

        // Each-based: price per item (varies by store slightly)
        $basePrice = match ($product->sku) {
            'RING-GOLD-A' => 5_500_000,
            'BRACE-GOLD-B' => 12_000_000,
            'NECK-GOLD-C' => 8_500_000,
            'EAR-GOLD-D' => 3_200_000,
            'PEND-GOLD-E' => 4_800_000,
            'SET-GOLD-F' => 25_000_000,
            default => 5_000_000,
        };

        // Add small variation per store (for realism)
        $variation = ['TEA' => 0, 'TEB' => 100_000, 'TEC' => -50_000];

        return $basePrice + ($variation[$store->code] ?? 0);
    }

    private function getCost(Product $product, Store $store): int
    {
        // Cost is typically 85-90% of selling price
        $price = $this->getPrice($product, $store);

        return (int) ($price * 0.88);
    }

    private function getInitialStock(Product $product): int
    {
        // Weight-based: stock in grams
        if ($product->unit_type === 'WEIGHT') {
            return rand(5000, 15000); // 5kg to 15kg
        }

        // Each-based: stock in units
        return rand(10, 50);
    }
}
