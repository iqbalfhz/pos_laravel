<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Register;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Models\User;
use App\Policies\BranchPolicy;
use App\Policies\InventoryPolicy;
use App\Policies\ProductPolicy;
use App\Policies\RegisterPolicy;
use App\Policies\SalePolicy;
use App\Policies\ShiftPolicy;
use App\Policies\StorePolicy;
use App\Policies\StoreProductPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Branch::class => BranchPolicy::class,
        Store::class => StorePolicy::class,
        Product::class => ProductPolicy::class,
        StoreProduct::class => StoreProductPolicy::class,
        Shift::class => ShiftPolicy::class,
        Sale::class => SalePolicy::class,
        User::class => UserPolicy::class,
        Inventory::class => InventoryPolicy::class,
        Register::class => RegisterPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}
