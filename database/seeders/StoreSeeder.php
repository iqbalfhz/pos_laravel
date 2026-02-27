<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::where('code', 'TCM')->first();

        $stores = [
            [
                'name' => 'Toko Emas A',
                'code' => 'TEA',
                'address' => 'Tangcity Mall Lt. 1 Blok A1',
                'phone' => '021-11111111',
                'receipt_header' => 'TOKO EMAS A - TANGCITY MALL',
                'receipt_footer' => 'Terima kasih atas kunjungan Anda',
            ],
            [
                'name' => 'Toko Emas B',
                'code' => 'TEB',
                'address' => 'Tangcity Mall Lt. 1 Blok A2',
                'phone' => '021-22222222',
                'receipt_header' => 'TOKO EMAS B - TANGCITY MALL',
                'receipt_footer' => 'Terima kasih atas kunjungan Anda',
            ],
            [
                'name' => 'Toko Emas C',
                'code' => 'TEC',
                'address' => 'Tangcity Mall Lt. 1 Blok A3',
                'phone' => '021-33333333',
                'receipt_header' => 'TOKO EMAS C - TANGCITY MALL',
                'receipt_footer' => 'Terima kasih atas kunjungan Anda',
            ],
        ];

        foreach ($stores as $storeData) {
            Store::create([
                'branch_id' => $branch->id,
                'name' => $storeData['name'],
                'code' => $storeData['code'],
                'address' => $storeData['address'],
                'phone' => $storeData['phone'],
                'receipt_header' => $storeData['receipt_header'],
                'receipt_footer' => $storeData['receipt_footer'],
                'is_active' => true,
            ]);
        }
    }
}
