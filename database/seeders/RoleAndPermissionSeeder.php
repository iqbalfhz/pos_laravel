<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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
