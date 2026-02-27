# Phase 8: Permissions and Access Control

## Overview

Implement comprehensive role-based access control:

1. Policy-based authorization
2. Resource-level permissions
3. Store-specific data scoping
4. Menu visibility control
5. Field-level permissions

## Role Hierarchy

```
super_admin (Full Access)
  └─ owner (All stores)
  └─ store_manager (Store-specific + management)
  └─ supervisor (Store-specific + void/refund)
  └─ cashier (Store-specific + POS only)
```

## Implementation

### 1. Generate Policies

```bash
php artisan make:policy BranchPolicy --model=Branch
php artisan make:policy StorePolicy --model=Store
php artisan make:policy ProductPolicy --model=Product
php artisan make:policy StoreProductPolicy --model=StoreProduct
php artisan make:policy ShiftPolicy --model=Shift
php artisan make:policy SalePolicy --model=Sale
```

### 2. Store Policy (Example)

**File**: `app/Policies/StorePolicy.php`

```php
<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    /**
     * Determine if user can view any stores
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_stores') || $user->can('view_own_store');
    }

    /**
     * Determine if user can view a store
     */
    public function view(User $user, Store $store): bool
    {
        // Super admin and owner can view all
        if ($user->hasRole(['super_admin', 'owner'])) {
            return true;
        }

        // Users with store_id can only view their store
        if ($user->store_id) {
            return $user->store_id === $store->id && $user->can('view_own_store');
        }

        return $user->can('view_stores');
    }

    /**
     * Determine if user can create stores
     */
    public function create(User $user): bool
    {
        return $user->can('manage_stores');
    }

    /**
     * Determine if user can update a store
     */
    public function update(User $user, Store $store): bool
    {
        // Super admin and owner can update any
        if ($user->hasRole(['super_admin', 'owner'])) {
            return true;
        }

        // Store managers can only update their own store
        if ($user->store_id === $store->id) {
            return $user->can('manage_stores');
        }

        return false;
    }

    /**
     * Determine if user can delete a store
     */
    public function delete(User $user, Store $store): bool
    {
        return $user->hasRole(['super_admin', 'owner']) && $user->can('manage_stores');
    }

    /**
     * Determine if user can restore a store
     */
    public function restore(User $user, Store $store): bool
    {
        return $user->hasRole(['super_admin', 'owner']) && $user->can('manage_stores');
    }
}
```

### 3. Sale Policy (with store scoping)

**File**: `app/Policies/SalePolicy.php`

```php
<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    /**
     * Determine if user can view any sales
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_sales');
    }

    /**
     * Determine if user can view a sale
     */
    public function view(User $user, Sale $sale): bool
    {
        // Super admin and owner can view all
        if ($user->hasRole(['super_admin', 'owner'])) {
            return true;
        }

        // Users can only view sales from their store
        if ($user->store_id) {
            return $user->store_id === $sale->store_id && $user->can('view_sales');
        }

        return $user->can('view_sales');
    }

    /**
     * Determine if user can void a sale
     */
    public function void(User $user, Sale $sale): bool
    {
        // Must be from same store
        if ($user->store_id && $user->store_id !== $sale->store_id) {
            return false;
        }

        // Only certain roles can void
        return $user->can('void_sale');
    }

    /**
     * Determine if user can refund a sale
     */
    public function refund(User $user, Sale $sale): bool
    {
        // Must be from same store
        if ($user->store_id && $user->store_id !== $sale->store_id) {
            return false;
        }

        // Only certain roles can refund
        return $user->can('refund_sale');
    }
}
```

### 4. Shift Policy

**File**: `app/Policies/ShiftPolicy.php`

```php
<?php

namespace App\Policies;

use App\Models\Shift;
use App\Models\User;

class ShiftPolicy
{
    /**
     * Determine if user can view any shifts
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_shifts') || $user->can('view_own_shifts');
    }

    /**
     * Determine if user can view a shift
     */
    public function view(User $user, Shift $shift): bool
    {
        // Super admin and owner can view all
        if ($user->hasRole(['super_admin', 'owner'])) {
            return true;
        }

        // Store managers can view all shifts in their store
        if ($user->hasRole('store_manager') && $user->store_id === $shift->store_id) {
            return $user->can('view_shifts');
        }

        // Cashiers can only view their own shifts
        if ($user->hasRole('cashier') && $shift->cashier_id === $user->id) {
            return $user->can('view_own_shifts');
        }

        return false;
    }

    /**
     * Determine if user can create a shift
     */
    public function create(User $user): bool
    {
        // Only users with a store can create shifts
        return $user->store_id && $user->can('manage_shifts');
    }

    /**
     * Determine if user can close a shift
     */
    public function close(User $user, Shift $shift): bool
    {
        // Can only close own shift or if manager/supervisor
        if ($shift->cashier_id === $user->id) {
            return true;
        }

        return $user->hasRole(['store_manager', 'supervisor'])
            && $user->store_id === $shift->store_id
            && $user->can('manage_shifts');
    }
}
```

### 5. Register Policies in AuthServiceProvider

**File**: `app/Providers/AuthServiceProvider.php`

```php
<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\Store;
use App\Models\Product;
use App\Models\StoreProduct;
use App\Models\Shift;
use App\Models\Sale;
use App\Policies\BranchPolicy;
use App\Policies\StorePolicy;
use App\Policies\ProductPolicy;
use App\Policies\StoreProductPolicy;
use App\Policies\ShiftPolicy;
use App\Policies\SalePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Branch::class => BranchPolicy::class,
        Store::class => StorePolicy::class,
        Product::class => ProductPolicy::class,
        StoreProduct::class => StoreProductPolicy::class,
        Shift::class => ShiftPolicy::class,
        Sale::class => SalePolicy::class,
    ];

    public function boot(): void
    {
        //
    }
}
```

### 6. Apply Policies to Resources

Update existing resources to use policies. Example for `StoreResource`:

**File**: `app/Filament/Resources/StoreResource.php`

```php
public static function canViewAny(): bool
{
    return auth()->user()->can('viewAny', Store::class);
}

public static function canCreate(): bool
{
    return auth()->user()->can('create', Store::class);
}

public static function canEdit(Model $record): bool
{
    return auth()->user()->can('update', $record);
}

public static function canDelete(Model $record): bool
{
    return auth()->user()->can('delete', $record);
}
```

### 7. Navigation Visibility

Control menu visibility based on roles and permissions in `AdminPanelProvider`:

**File**: `app/Providers/Filament/AdminPanelProvider.php`

```php
use Filament\Navigation\NavigationItem;
use Filament\Navigation\NavigationGroup;

public function panel(Panel $panel): Panel
{
    return $panel
        // ... other config
        ->navigationItems([
            NavigationItem::make('POS')
                ->url(fn(): string => POS::getUrl())
                ->icon('heroicon-o-computer-desktop')
                ->group('POS')
                ->sort(1)
                ->visible(fn(): bool => auth()->user()->can('access_pos')),
        ]);
}
```

### 8. Resource Navigation Visibility

Add to each resource:

```php
protected static function shouldRegisterNavigation(): bool
{
    // Example for BranchResource
    return auth()->user()->can('view_branches');
}
```

### 9. Page-Level Authorization

For custom pages (POS, Reports), add authorization:

**File**: `app/Filament/Pages/POS.php`

```php
public static function canAccess(): bool
{
    return auth()->user()->can('access_pos');
}
```

**File**: `app/Filament/Pages/SalesReport.php`

```php
public static function canAccess(): bool
{
    $user = auth()->user();

    return $user->can('view_reports')
        || $user->can('view_own_store_reports')
        || $user->can('view_all_stores_reports');
}
```

### 10. Field-Level Permissions

In forms, conditionally show/hide fields:

```php
Forms\Components\Select::make('store_id')
    ->relationship('store', 'name')
    ->required()
    ->default(fn() => auth()->user()->store_id)
    ->disabled(fn() => auth()->user()->store_id !== null)
    ->visible(fn() => auth()->user()->hasRole(['super_admin', 'owner'])),
```

### 11. Action-Level Permissions

In table actions:

```php
Tables\Actions\Action::make('void')
    ->label('Void')
    ->icon('heroicon-o-x-circle')
    ->color('danger')
    ->requiresConfirmation()
    ->visible(fn(Sale $record) => auth()->user()->can('void', $record))
    ->action(function (Sale $record) {
        // Void logic
    }),
```

### 12. Middleware for Additional Protection

Create middleware for store-specific access:

**File**: `app/Http/Middleware/EnsureUserHasStore.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserHasStore
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->user()->hasRole('cashier') && !auth()->user()->store_id) {
            abort(403, 'You must be assigned to a store.');
        }

        return $next($request);
    }
}
```

Register in `app/Http/Kernel.php`:

```php
protected $middlewareAliases = [
    // ...
    'has.store' => \App\Http\Middleware\EnsureUserHasStore::class,
];
```

Apply to panel in `AdminPanelProvider`:

```php
->middleware([
    // ...
    'has.store',
])
```

## Testing Permissions

### Test Cases to Verify

1. **Super Admin**
    - ✅ Can access all resources
    - ✅ Can view all stores
    - ✅ Can manage all data

2. **Owner**
    - ✅ Can view all stores
    - ✅ Can view consolidated reports
    - ✅ Cannot manage Shield settings

3. **Store Manager**
    - ✅ Can only see their store's data
    - ✅ Can manage store products
    - ✅ Can view store reports
    - ✅ Cannot see other stores

4. **Supervisor**
    - ✅ Can access POS
    - ✅ Can void sales
    - ✅ Can approve cash movements
    - ✅ Cannot manage products

5. **Cashier**
    - ✅ Can access POS
    - ✅ Can view their own shifts
    - ✅ Cannot void sales
    - ✅ Cannot access reports
    - ✅ Cannot see admin resources

## Security Checklist

- [ ] All policies created and registered
- [ ] Policies applied to all resources
- [ ] Navigation items respect permissions
- [ ] Custom pages check authorization
- [ ] Store scoping applied to queries
- [ ] Field-level permissions implemented
- [ ] Action-level permissions working
- [ ] Middleware protecting routes
- [ ] Test all roles thoroughly
- [ ] Prevent privilege escalation
- [ ] Audit logs capturing all actions
- [ ] Shield permissions generated correctly

---

**Next Phase**: Testing and Deployment (see `09-testing-and-deployment.md`)
