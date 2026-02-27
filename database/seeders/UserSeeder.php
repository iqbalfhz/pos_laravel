<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $storeA = Store::where('code', 'TEA')->first();
        $storeB = Store::where('code', 'TEB')->first();
        $storeC = Store::where('code', 'TEC')->first();

        // Super Admin (no store assignment)
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@pos.com',
            'password' => Hash::make('password'),
            'store_id' => null,
        ]);
        $superAdmin->assignRole('super_admin');

        // Owner (no store assignment, can access all)
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@pos.com',
            'password' => Hash::make('password'),
            'store_id' => null,
        ]);
        $owner->assignRole('owner');

        // Store A Manager
        $managerA = User::create([
            'name' => 'Manager Toko A',
            'email' => 'manager.a@pos.com',
            'password' => Hash::make('password'),
            'store_id' => $storeA->id,
        ]);
        $managerA->assignRole('store_manager');

        // Store A Cashiers
        $cashierA1 = User::create([
            'name' => 'Kasir A1',
            'email' => 'cashier.a1@pos.com',
            'password' => Hash::make('password'),
            'store_id' => $storeA->id,
        ]);
        $cashierA1->assignRole('cashier');

        $cashierA2 = User::create([
            'name' => 'Kasir A2',
            'email' => 'cashier.a2@pos.com',
            'password' => Hash::make('password'),
            'store_id' => $storeA->id,
        ]);
        $cashierA2->assignRole('cashier');

        // Store B Manager
        $managerB = User::create([
            'name' => 'Manager Toko B',
            'email' => 'manager.b@pos.com',
            'password' => Hash::make('password'),
            'store_id' => $storeB->id,
        ]);
        $managerB->assignRole('store_manager');

        // Store B Cashier
        $cashierB1 = User::create([
            'name' => 'Kasir B1',
            'email' => 'cashier.b1@pos.com',
            'password' => Hash::make('password'),
            'store_id' => $storeB->id,
        ]);
        $cashierB1->assignRole('cashier');

        // Store C Manager
        $managerC = User::create([
            'name' => 'Manager Toko C',
            'email' => 'manager.c@pos.com',
            'password' => Hash::make('password'),
            'store_id' => $storeC->id,
        ]);
        $managerC->assignRole('store_manager');

        // Store C Cashier & Supervisor
        $cashierC1 = User::create([
            'name' => 'Kasir C1',
            'email' => 'cashier.c1@pos.com',
            'password' => Hash::make('password'),
            'store_id' => $storeC->id,
        ]);
        $cashierC1->assignRole('cashier');

        $supervisorC = User::create([
            'name' => 'Supervisor C',
            'email' => 'supervisor.c@pos.com',
            'password' => Hash::make('password'),
            'store_id' => $storeC->id,
        ]);
        $supervisorC->assignRole('supervisor');
    }
}
