# Phase 4: Seeders and Initial Data

## Overview

Create seeders for initial data to test the system. This includes:

1. Roles and permissions
2. Sample branch (Tangcity Mall)
3. Sample stores (Store A, B, C)
4. Registers for each store
5. Users (admin, cashiers)
6. Sample products
7. Store products with pricing
8. Initial inventory

## Seeder Creation

```bash
php artisan make:seeder RoleAndPermissionSeeder
php artisan make:seeder BranchSeeder
php artisan make:seeder StoreSeeder
php artisan make:seeder RegisterSeeder
php artisan make:seeder UserSeeder
php artisan make:seeder ProductSeeder
php artisan make:seeder StoreProductSeeder
```

## Seeder Implementations

### 1. RoleAndPermissionSeeder

**File**: `database/seeders/RoleAndPermissionSeeder.php`

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create roles
        $superAdmin = Role::create(['name' => 'super_admin']);
        $owner = Role::create(['name' => 'owner']);
        $storeManager = Role::create(['name' => 'store_manager']);
        $cashier = Role::create(['name' => 'cashier']);
        $supervisor = Role::create(['name' => 'supervisor']);

        // Create permissions
        $permissions = [
            // POS
            'access_pos',

            // Sales
            'view_sales',
            'void_sale',
            'refund_sale',

            // Shifts
            'view_shifts',
            'manage_shifts',
            'view_own_shifts',

            // Cash Movements
            'view_cash_movements',
            'create_cash_movement',
            'approve_cash_movement',

            // Inventory
            'view_inventory',
            'manage_inventory',
            'adjust_stock',

            // Store Products
            'view_store_products',
            'manage_store_products',

            // Products
            'view_products',
            'manage_products',

            // Stores
            'view_stores',
            'manage_stores',
            'view_own_store',

            // Branches
            'view_branches',
            'manage_branches',

            // Registers
            'view_registers',
            'manage_registers',

            // Users
            'view_users',
            'manage_users',

            // Reports
            'view_reports',
            'view_own_store_reports',
            'view_all_stores_reports',
            'export_reports',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Assign permissions to roles

        // Super Admin - all permissions
        $superAdmin->givePermissionTo(Permission::all());

        // Owner - all except super admin tasks
        $owner->givePermissionTo([
            'view_sales',
            'void_sale',
            'refund_sale',
            'view_shifts',
            'manage_shifts',
            'view_cash_movements',
            'approve_cash_movement',
            'view_inventory',
            'manage_inventory',
            'adjust_stock',
            'view_store_products',
            'manage_store_products',
            'view_products',
            'manage_products',
            'view_stores',
            'manage_stores',
            'view_branches',
            'view_registers',
            'manage_registers',
            'view_users',
            'manage_users',
            'view_reports',
            'view_all_stores_reports',
            'export_reports',
        ]);

        // Store Manager
        $storeManager->givePermissionTo([
            'access_pos',
            'view_sales',
            'void_sale',
            'view_shifts',
            'manage_shifts',
            'view_cash_movements',
            'create_cash_movement',
            'approve_cash_movement',
            'view_inventory',
            'manage_inventory',
            'adjust_stock',
            'view_store_products',
            'manage_store_products',
            'view_products',
            'view_own_store',
            'view_registers',
            'view_users',
            'view_reports',
            'view_own_store_reports',
            'export_reports',
        ]);

        // Supervisor
        $supervisor->givePermissionTo([
            'access_pos',
            'view_sales',
            'void_sale',
            'refund_sale',
            'view_shifts',
            'view_own_shifts',
            'view_cash_movements',
            'approve_cash_movement',
            'view_inventory',
            'view_store_products',
            'view_own_store',
            'view_reports',
            'view_own_store_reports',
        ]);

        // Cashier
        $cashier->givePermissionTo([
            'access_pos',
            'view_own_shifts',
            'view_own_store',
            'view_store_products',
            'view_inventory',
        ]);
    }
}
```

### 2. BranchSeeder

**File**: `database/seeders/BranchSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::create([
            'name' => 'Tangcity Mall',
            'code' => 'TCM',
            'address' => 'Jl. Gatot Subroto, Tangerang',
            'phone' => '021-12345678',
            'is_active' => true,
        ]);
    }
}
```

### 3. StoreSeeder

**File**: `database/seeders/StoreSeeder.php`

```php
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
```

### 4. RegisterSeeder

**File**: `database/seeders/RegisterSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\Register;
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
                'device_id' => $store->code . '-REG01',
                'is_active' => true,
            ]);

            // Optional: Register 2 for some stores
            if (in_array($store->code, ['TEA', 'TEB'])) {
                Register::create([
                    'store_id' => $store->id,
                    'name' => 'Register 2',
                    'device_id' => $store->code . '-REG02',
                    'is_active' => true,
                ]);
            }
        }
    }
}
```

### 5. UserSeeder

**File**: `database/seeders/UserSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Store;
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
```

### 6. ProductSeeder

**File**: `database/seeders/ProductSeeder.php`

```php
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
```

### 7. StoreProductSeeder

**File**: `database/seeders/StoreProductSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\Product;
use App\Models\StoreProduct;
use App\Models\Inventory;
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
            return match($product->sku) {
                'GOLD-24K' => 1_100_000, // Rp 1,100,000/gram
                'GOLD-22K' => 1_000_000, // Rp 1,000,000/gram
                'GOLD-18K' => 850_000,   // Rp 850,000/gram
                'SILVER-925' => 15_000,  // Rp 15,000/gram
                default => 1_000_000,
            };
        }

        // Each-based: price per item (varies by store slightly)
        $basePrice = match($product->sku) {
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
```

### 8. Update DatabaseSeeder

**File**: `database/seeders/DatabaseSeeder.php`

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            BranchSeeder::class,
            StoreSeeder::class,
            RegisterSeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
            StoreProductSeeder::class,
        ]);
    }
}
```

## Run Seeders

```bash
# Fresh migration with seeders
php artisan migrate:fresh --seed

# Or run specific seeder
php artisan db:seed --class=RoleAndPermissionSeeder
```

## Test Users

After seeding, you can login with:

| Role         | Email                | Password | Store  |
| ------------ | -------------------- | -------- | ------ |
| Super Admin  | admin@pos.com        | password | -      |
| Owner        | owner@pos.com        | password | -      |
| Manager A    | manager.a@pos.com    | password | Toko A |
| Cashier A1   | cashier.a1@pos.com   | password | Toko A |
| Cashier A2   | cashier.a2@pos.com   | password | Toko A |
| Manager B    | manager.b@pos.com    | password | Toko B |
| Cashier B1   | cashier.b1@pos.com   | password | Toko B |
| Manager C    | manager.c@pos.com    | password | Toko C |
| Cashier C1   | cashier.c1@pos.com   | password | Toko C |
| Supervisor C | supervisor.c@pos.com | password | Toko C |

## Checklist

- [ ] All seeders created
- [ ] Roles and permissions seeded
- [ ] Branch seeded (Tangcity Mall)
- [ ] 3 stores seeded (A, B, C)
- [ ] Registers seeded
- [ ] Users seeded with roles
- [ ] Products seeded (weight + each types)
- [ ] Store products with pricing seeded
- [ ] Initial inventory created
- [ ] Can login with test users
- [ ] Data visible in Filament (after resources created)

---

**Next Phase**: Filament Resources (see `05-filament-resources.md`)
