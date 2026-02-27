<?php

namespace Database\Seeders;

use App\Models\Register;
use App\Models\Store;
use Illuminate\Database\Seeder;

class RegisterSeeder extends Seeder
{
    public function run(): void
    {
        $stores = Store::all();

        foreach ($stores as $store) {
            // Register 1 for each store
            Register::create([
                'store_id' => $store->id,
                'name' => 'Register 1',
                'device_id' => $store->code.'-REG01',
                'is_active' => true,
            ]);

            // Optional: Register 2 for some stores
            if (in_array($store->code, ['TEA', 'TEB'])) {
                Register::create([
                    'store_id' => $store->id,
                    'name' => 'Register 2',
                    'device_id' => $store->code.'-REG02',
                    'is_active' => true,
                ]);
            }
        }
    }
}
