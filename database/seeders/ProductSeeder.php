<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            // Weight-based products (gold)
            [
                'name' => 'Emas 24K',
                'sku' => 'GOLD-24K',
                'barcode' => '1000000000001',
                'unit_type' => 'WEIGHT',
            ],
            [
                'name' => 'Emas 22K',
                'sku' => 'GOLD-22K',
                'barcode' => '1000000000002',
                'unit_type' => 'WEIGHT',
            ],
            [
                'name' => 'Emas 18K',
                'sku' => 'GOLD-18K',
                'barcode' => '1000000000003',
                'unit_type' => 'WEIGHT',
            ],
            [
                'name' => 'Perak 925',
                'sku' => 'SILVER-925',
                'barcode' => '1000000000004',
                'unit_type' => 'WEIGHT',
            ],

            // Each-based products (jewelry items)
            [
                'name' => 'Cincin Emas Model A',
                'sku' => 'RING-GOLD-A',
                'barcode' => '2000000000001',
                'unit_type' => 'EACH',
            ],
            [
                'name' => 'Gelang Emas Model B',
                'sku' => 'BRACE-GOLD-B',
                'barcode' => '2000000000002',
                'unit_type' => 'EACH',
            ],
            [
                'name' => 'Kalung Emas Model C',
                'sku' => 'NECK-GOLD-C',
                'barcode' => '2000000000003',
                'unit_type' => 'EACH',
            ],
            [
                'name' => 'Anting Emas Model D',
                'sku' => 'EAR-GOLD-D',
                'barcode' => '2000000000004',
                'unit_type' => 'EACH',
            ],
            [
                'name' => 'Liontin Emas Model E',
                'sku' => 'PEND-GOLD-E',
                'barcode' => '2000000000005',
                'unit_type' => 'EACH',
            ],
            [
                'name' => 'Perhiasan Set F',
                'sku' => 'SET-GOLD-F',
                'barcode' => '2000000000006',
                'unit_type' => 'EACH',
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
