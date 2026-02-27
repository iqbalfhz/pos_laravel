# Phase 3: Models and Relationships

## Model Generation

Generate all Eloquent models:

```bash
# Core structure
php artisan make:model Branch
php artisan make:model Store
php artisan make:model Register

# Products & Inventory
php artisan make:model Product
php artisan make:model StoreProduct
php artisan make:model Inventory
php artisan make:model StockMovement

# Operations
php artisan make:model Shift
php artisan make:model CashMovement

# Sales
php artisan make:model Sale
php artisan make:model SaleItem
php artisan make:model Payment
```

## Model Implementations

### 1. Branch Model

**File**: `app/Models/Branch.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Branch extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'name',
        'code',
        'address',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'code', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }
}
```

### 2. Store Model

**File**: `app/Models/Store.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Store extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'branch_id',
        'name',
        'code',
        'address',
        'phone',
        'receipt_header',
        'receipt_footer',
        'logo_path',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'code', 'branch_id', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function registers(): HasMany
    {
        return $this->hasMany(Register::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function storeProducts(): HasMany
    {
        return $this->hasMany(StoreProduct::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
```

### 3. User Model (Update)

**File**: `app/Models/User.php` - Add to existing User model

```php
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, LogsActivity;

    protected $fillable = [
        'store_id',
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'store_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class, 'cashier_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'cashier_id');
    }

    // Scopes
    public function scopeForStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }
}
```

### 4. Register Model

**File**: `app/Models/Register.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Register extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'store_id',
        'name',
        'device_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'store_id', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
```

### 5. Product Model

**File**: `app/Models/Product.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Product extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'name',
        'sku',
        'barcode',
        'unit_type',
    ];

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'sku', 'barcode', 'unit_type'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function storeProducts(): HasMany
    {
        return $this->hasMany(StoreProduct::class);
    }

    // Accessors
    public function isWeight(): bool
    {
        return $this->unit_type === 'WEIGHT';
    }

    public function isEach(): bool
    {
        return $this->unit_type === 'EACH';
    }
}
```

### 6. StoreProduct Model

**File**: `app/Models/StoreProduct.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class StoreProduct extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'store_id',
        'product_id',
        'price_per_unit_rp',
        'cost_per_unit_rp',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price_per_unit_rp' => 'integer',
        'cost_per_unit_rp' => 'integer',
    ];

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['price_per_unit_rp', 'cost_per_unit_rp', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    // Accessors
    public function getPriceRpAttribute(): int
    {
        return $this->price_per_unit_rp;
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->price_per_unit_rp, 0, ',', '.');
    }
}
```

### 7. Inventory Model

**File**: `app/Models/Inventory.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_product_id',
        'stock_units',
    ];

    protected $casts = [
        'stock_units' => 'integer',
    ];

    // Relationships
    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }

    // Methods
    public function hasStock(int $requiredUnits): bool
    {
        return $this->stock_units >= $requiredUnits;
    }

    public function addStock(int $units): void
    {
        $this->increment('stock_units', $units);
    }

    public function reduceStock(int $units): void
    {
        $this->decrement('stock_units', $units);
    }
}
```

### 8. StockMovement Model

**File**: `app/Models/StockMovement.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'store_product_id',
        'qty_units',
        'type',
        'ref_table',
        'ref_id',
        'created_by',
        'note',
    ];

    protected $casts = [
        'qty_units' => 'integer',
    ];

    // Relationships
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
```

### 9. Shift Model

**File**: `app/Models/Shift.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Shift extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'store_id',
        'register_id',
        'cashier_id',
        'status',
        'opening_cash_rp',
        'closing_cash_rp',
        'expected_cash_rp',
        'difference_rp',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'opening_cash_rp' => 'integer',
        'closing_cash_rp' => 'integer',
        'expected_cash_rp' => 'integer',
        'difference_rp' => 'integer',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'opening_cash_rp', 'closing_cash_rp'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function register(): BelongsTo
    {
        return $this->belongsTo(Register::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->where('status', 'OPEN');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'CLOSED');
    }

    // Methods
    public function isOpen(): bool
    {
        return $this->status === 'OPEN';
    }

    public function isClosed(): bool
    {
        return $this->status === 'CLOSED';
    }
}
```

### 10. CashMovement Model

**File**: `app/Models/CashMovement.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class CashMovement extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'shift_id',
        'type',
        'amount_rp',
        'note',
        'approved_by',
    ];

    protected $casts = [
        'amount_rp' => 'integer',
    ];

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
```

### 11. Sale Model

**File**: `app/Models/Sale.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Sale extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'store_id',
        'register_id',
        'shift_id',
        'cashier_id',
        'invoice_no',
        'status',
        'subtotal_rp',
        'discount_rp',
        'tax_rp',
        'total_rp',
    ];

    protected $casts = [
        'subtotal_rp' => 'integer',
        'discount_rp' => 'integer',
        'tax_rp' => 'integer',
        'total_rp' => 'integer',
    ];

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'total_rp'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function register(): BelongsTo
    {
        return $this->belongsTo(Register::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // Accessors
    public function getFormattedTotalAttribute(): string
    {
        return 'Rp ' . number_format($this->total_rp, 0, ',', '.');
    }
}
```

### 12. SaleItem Model

**File**: `app/Models/SaleItem.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'store_product_id',
        'qty_units',
        'price_per_unit_rp',
        'cost_per_unit_rp',
        'subtotal_rp',
    ];

    protected $casts = [
        'qty_units' => 'integer',
        'price_per_unit_rp' => 'integer',
        'cost_per_unit_rp' => 'integer',
        'subtotal_rp' => 'integer',
    ];

    // Relationships
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }
}
```

### 13. Payment Model

**File**: `app/Models/Payment.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'method',
        'amount_rp',
        'ref_no',
    ];

    protected $casts = [
        'amount_rp' => 'integer',
    ];

    // Relationships
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
```

## Relationship Diagram

```
Branch
  └─ hasMany → Store
                 ├─ hasMany → Register
                 ├─ hasMany → User
                 ├─ hasMany → StoreProduct
                 │             ├─ belongsTo → Product
                 │             ├─ hasOne → Inventory
                 │             ├─ hasMany → SaleItem
                 │             └─ hasMany → StockMovement
                 ├─ hasMany → Sale
                 │             ├─ hasMany → SaleItem
                 │             └─ hasMany → Payment
                 └─ hasMany → Shift
                               └─ hasMany → CashMovement
```

## Checklist

- [ ] All 13 models created
- [ ] Relationships defined correctly
- [ ] Activity logging configured
- [ ] Casts properly set
- [ ] Fillable arrays defined
- [ ] Scope methods added where needed
- [ ] Helper methods added
- [ ] User model updated with store_id

---

**Next Phase**: Seeders (see `04-seeders.md`)
