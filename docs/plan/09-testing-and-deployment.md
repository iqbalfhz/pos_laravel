# Phase 9: Testing and Deployment

## Overview

Final phase covering:

1. Testing strategies
2. Data validation
3. Performance optimization
4. Security hardening
5. Deployment preparation
6. Production checklist

## Testing

### 1. Feature Testing

**Generate test files:**

```bash
php artisan make:test CheckoutServiceTest
php artisan make:test ShiftManagementTest
php artisan make:test InventoryManagementTest
php artisan make:test PermissionsTest
```

**Example: CheckoutServiceTest**

**File**: `tests/Feature/CheckoutServiceTest.php`

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Store;
use App\Models\Register;
use App\Models\Shift;
use App\Models\StoreProduct;
use App\Models\Inventory;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $cashier;
    protected Shift $shift;
    protected StoreProduct $storeProduct;

    public function setUp(): void
    {
        parent::setUp();

        $this->seed(); // Seed roles and permissions

        $store = Store::factory()->create();
        $register = Register::factory()->create(['store_id' => $store->id]);

        $this->cashier = User::factory()->create(['store_id' => $store->id]);
        $this->cashier->assignRole('cashier');

        $this->shift = Shift::factory()->create([
            'store_id' => $store->id,
            'register_id' => $register->id,
            'cashier_id' => $this->cashier->id,
            'status' => 'OPEN',
        ]);

        $this->storeProduct = StoreProduct::factory()->create([
            'store_id' => $store->id,
            'price_per_unit_rp' => 1000000,
        ]);

        Inventory::create([
            'store_product_id' => $this->storeProduct->id,
            'stock_units' => 1000,
        ]);
    }

    public function test_checkout_creates_sale_successfully()
    {
        $checkoutService = app(CheckoutService::class);

        $sale = $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                [
                    'method' => 'CASH',
                    'amount_rp' => 10000000,
                ],
            ],
        ]);

        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'total_rp' => 10000000,
            'status' => 'COMPLETED',
        ]);

        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'store_product_id' => $this->storeProduct->id,
            'qty_units' => 10,
        ]);

        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'method' => 'CASH',
            'amount_rp' => 10000000,
        ]);
    }

    public function test_checkout_reduces_inventory()
    {
        $checkoutService = app(CheckoutService::class);

        $initialStock = $this->storeProduct->inventory->stock_units;

        $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                ['method' => 'CASH', 'amount_rp' => 10000000],
            ],
        ]);

        $this->storeProduct->inventory->refresh();

        $this->assertEquals($initialStock - 10, $this->storeProduct->inventory->stock_units);
    }

    public function test_checkout_creates_stock_movement()
    {
        $checkoutService = app(CheckoutService::class);

        $sale = $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                ['method' => 'CASH', 'amount_rp' => 10000000],
            ],
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_product_id' => $this->storeProduct->id,
            'qty_units' => -10,
            'type' => 'SALE',
            'ref_table' => 'sales',
            'ref_id' => $sale->id,
        ]);
    }

    public function test_checkout_fails_with_closed_shift()
    {
        $this->shift->update(['status' => 'CLOSED']);

        $checkoutService = app(CheckoutService::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Shift is not open');

        $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                ['method' => 'CASH', 'amount_rp' => 10000000],
            ],
        ]);
    }

    public function test_checkout_fails_with_insufficient_stock()
    {
        $this->storeProduct->inventory->update(['stock_units' => 5]);

        $checkoutService = app(CheckoutService::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Insufficient stock');

        $checkoutService->process([
            'shift_id' => $this->shift->id,
            'items' => [
                [
                    'store_product_id' => $this->storeProduct->id,
                    'qty_units' => 10,
                    'price_per_unit_rp' => 1000000,
                    'subtotal_rp' => 10000000,
                ],
            ],
            'payments' => [
                ['method' => 'CASH', 'amount_rp' => 10000000],
            ],
        ]);
    }
}
```

### 2. Create Factories

```bash
php artisan make:factory BranchFactory
php artisan make:factory StoreFactory
php artisan make:factory RegisterFactory
php artisan make:factory ProductFactory
php artisan make:factory StoreProductFactory
php artisan make:factory ShiftFactory
```

**Example Factory:**

**File**: `database/factories/StoreFactory.php`

```php
<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

class StoreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'name' => fake()->company(),
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'address' => fake()->address(),
            'phone' => fake()->phoneNumber(),
            'is_active' => true,
        ];
    }
}
```

### 3. Run Tests

```bash
# Run all tests
php artisan test

# Run specific test
php artisan test --filter CheckoutServiceTest

# Run with coverage
php artisan test --coverage
```

## Performance Optimization

### 1. Database Indexing

Verify all indexes are in place (already in migrations):

- Foreign keys
- Frequently queried columns
- Date columns for reports
- Status columns

### 2. Eager Loading

Prevent N+1 queries in resources:

```php
public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->with(['store', 'product', 'inventory']);
}
```

### 3. Query Optimization

Use query scopes for common filters:

**File**: `app/Models/Sale.php`

```php
public function scopeCompleted($query)
{
    return $query->where('status', 'COMPLETED');
}

public function scopeInDateRange($query, $from, $to)
{
    return $query->whereBetween('created_at', [$from, $to]);
}

public function scopeForStore($query, $storeId)
{
    return $query->where('store_id', $storeId);
}
```

### 4. Caching

Implement caching for reports:

```php
use Illuminate\Support\Facades\Cache;

public function getDailySalesStats()
{
    return Cache::remember(
        "sales.daily.{$this->storeId}." . now()->format('Y-m-d'),
        now()->addHour(),
        function () {
            return Sale::forStore($this->storeId)
                ->completed()
                ->whereDate('created_at', now())
                ->sum('total_rp');
        }
    );
}
```

### 5. Queue Jobs for Heavy Tasks

For large reports or exports:

```bash
php artisan make:job GenerateSalesReportJob
```

```php
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class GenerateSalesReportJob implements ShouldQueue
{
    use Queueable;

    public function handle()
    {
        // Generate report
        // Send notification when done
    }
}
```

## Security Hardening

### 1. Environment Configuration

**File**: `.env.production`

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

# Strong app key
APP_KEY=base64:...

# Secure session
SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pos_production
DB_USERNAME=pos_user
DB_PASSWORD=strong_password_here

# Cache & Queue
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis

# Redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 2. Rate Limiting

**File**: `app/Providers/RouteServiceProvider.php`

```php
protected function configureRateLimiting()
{
    RateLimiter::for('api', function (Request $request) {
        return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
    });

    RateLimiter::for('login', function (Request $request) {
        return Limit::perMinute(5)->by($request->ip());
    });
}
```

### 3. HTTPS Enforcement

**File**: `app/Providers/AppServiceProvider.php`

```php
public function boot()
{
    if ($this->app->environment('production')) {
        \URL::forceScheme('https');
    }
}
```

### 4. Security Headers

Install middleware:

```bash
composer require bepsvpt/secure-headers
php artisan vendor:publish --provider="Bepsvpt\SecureHeaders\SecureHeadersServiceProvider"
```

### 5. Database Backup

```bash
composer require spatie/laravel-backup
php artisan vendor:publish --provider="Spatie\Backup\BackupServiceProvider"
```

Configure automated backups in `config/backup.php`.

## Deployment Checklist

### Pre-Deployment

- [ ] All tests passing
- [ ] Code reviewed
- [ ] Database migrations ready
- [ ] Seeders for production data ready
- [ ] Environment variables configured
- [ ] API keys and secrets secured

### Server Setup

- [ ] PHP 8.4+ installed
- [ ] MySQL configured
- [ ] Redis installed (for cache/sessions)
- [ ] Nginx/Apache configured
- [ ] SSL certificate installed
- [ ] Firewall configured
- [ ] Backup system configured

### Deployment Steps

```bash
# 1. Clone repository
git clone https://github.com/your-repo/pos.git
cd pos

# 2. Install dependencies
composer install --optimize-autoloader --no-dev
npm install && npm run build

# 3. Environment setup
cp .env.production .env
php artisan key:generate

# 4. Database setup
php artisan migrate --force
php artisan db:seed --class=RoleAndPermissionSeeder
php artisan shield:super-admin

# 5. Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 6. Set permissions
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# 7. Queue worker (if using queues)
php artisan queue:work --daemon
```

### Post-Deployment

- [ ] Verify all pages load
- [ ] Test login with all roles
- [ ] Test POS checkout flow
- [ ] Test reporting
- [ ] Test exports (PDF/Excel)
- [ ] Verify permissions working
- [ ] Monitor error logs
- [ ] Set up monitoring (e.g., Laravel Pulse, Horizon)

### Production Monitoring

Install monitoring tools:

```bash
# Laravel Pulse (performance monitoring)
composer require laravel/pulse
php artisan vendor:publish --provider="Laravel\Pulse\PulseServiceProvider"
php artisan migrate

# Laravel Horizon (queue monitoring)
composer require laravel/horizon
php artisan horizon:install
```

### Backup Strategy

Set up automated backups:

```bash
# Daily database backup
0 2 * * * cd /path/to/app && php artisan backup:run --only-db

# Weekly full backup
0 3 * * 0 cd /path/to/app && php artisan backup:run
```

## Final Production Checklist

### Security

- [ ] APP_DEBUG=false in production
- [ ] HTTPS enforced
- [ ] Strong passwords enforced
- [ ] Rate limiting configured
- [ ] Security headers set
- [ ] Database credentials secured
- [ ] Regular security updates scheduled

### Performance

- [ ] All caches enabled (config, route, view)
- [ ] Redis configured for sessions/cache
- [ ] Database indexes optimized
- [ ] Eager loading implemented
- [ ] Asset compilation (npm run build)
- [ ] CDN configured (if applicable)

### Data Integrity

- [ ] Database backups automated
- [ ] Transaction locking implemented
- [ ] Stock movement audit working
- [ ] Activity logging enabled
- [ ] Soft deletes on critical tables

### Functionality

- [ ] Multi-cashier checkout tested
- [ ] Race conditions handled
- [ ] Shift management working
- [ ] Reports accurate
- [ ] Exports functioning
- [ ] Receipt printing tested

### User Experience

- [ ] All roles tested
- [ ] Permissions verified
- [ ] Store scoping working
- [ ] Error messages clear
- [ ] Loading states implemented
- [ ] Mobile responsive (if required)

### Maintenance

- [ ] Logging configured
- [ ] Monitoring set up
- [ ] Error tracking (Sentry, Bugsnag)
- [ ] Maintenance mode procedure
- [ ] Update procedure documented
- [ ] Team training completed

---

## Conclusion

This completes the comprehensive implementation plan for the POS system. Follow each phase sequentially, testing thoroughly at each step. The system is designed to be:

- **Scalable**: Handle multiple stores and cashiers
- **Secure**: Role-based access with proper authorization
- **Reliable**: Transaction safety with stock locking
- **Auditable**: Complete activity and stock movement logs
- **Maintainable**: Clean architecture with services and policies

For questions or issues during implementation, refer back to the original documentation in `docs/Dokumentasi_Pos.md`.

**Total Implementation Time**: Estimated 3-4 weeks for a single developer, 2-3 weeks for a small team.

**Priority Features**:

1. Core POS functionality (Phase 1-6)
2. Reports and exports (Phase 7)
3. Advanced permissions (Phase 8)
4. Testing and deployment (Phase 9)

Good luck with your implementation!
