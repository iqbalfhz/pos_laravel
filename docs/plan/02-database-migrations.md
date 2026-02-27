# Phase 2: Database Migrations

## Migration Creation Order

Migrations must be created in dependency order. Follow this sequence:

```bash
# 1. Core structure
php artisan make:migration create_branches_table
php artisan make:migration create_stores_table
php artisan make:migration add_store_id_to_users_table
php artisan make:migration create_registers_table

# 2. Products & Inventory
php artisan make:migration create_products_table
php artisan make:migration create_store_products_table
php artisan make:migration create_inventories_table
php artisan make:migration create_stock_movements_table

# 3. Operations
php artisan make:migration create_shifts_table
php artisan make:migration create_cash_movements_table

# 4. Sales
php artisan make:migration create_sales_table
php artisan make:migration create_sale_items_table
php artisan make:migration create_payments_table
```

## Migration Files

### 1. Branches

**File**: `database/migrations/xxxx_create_branches_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->string('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
```

### 2. Stores

**File**: `database/migrations/xxxx_create_stores_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

            $table->string('name');
            $table->string('code', 20);
            $table->string('address')->nullable();
            $table->string('phone', 50)->nullable();

            $table->string('receipt_header')->nullable();
            $table->text('receipt_footer')->nullable();
            $table->string('logo_path')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['branch_id', 'code']);
            $table->index(['branch_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
```

### 3. Add Store ID to Users

**File**: `database/migrations/xxxx_add_store_id_to_users_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('store_id')
                ->nullable()
                ->after('id')
                ->constrained('stores')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->index('store_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['store_id']);
            $table->dropIndex(['store_id']);
            $table->dropColumn('store_id');
        });
    }
};
```

### 4. Registers

**File**: `database/migrations/xxxx_create_registers_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

            $table->string('name');
            $table->string('device_id')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'name']);
            $table->index(['store_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registers');
    }
};
```

### 5. Products (Master Global)

**File**: `database/migrations/xxxx_create_products_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku', 64)->nullable()->unique();
            $table->string('barcode', 64)->nullable()->unique();
            $table->enum('unit_type', ['WEIGHT', 'EACH'])->default('WEIGHT');
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
```

### 6. Store Products (Pricing per Store)

**File**: `database/migrations/xxxx_create_store_products_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

            $table->unsignedInteger('price_per_unit_rp');
            $table->unsignedInteger('cost_per_unit_rp')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'product_id']);
            $table->index(['store_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_products');
    }
};
```

### 7. Inventories

**File**: `database/migrations/xxxx_create_inventories_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_product_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->unsignedBigInteger('stock_units')->default(0);
            $table->timestamps();

            $table->unique('store_product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
```

### 8. Stock Movements

**File**: `database/migrations/xxxx_create_stock_movements_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('store_product_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

            $table->bigInteger('qty_units'); // Can be negative for OUT
            $table->enum('type', ['SALE', 'PURCHASE', 'ADJUSTMENT', 'RETURN', 'TRANSFER_IN', 'TRANSFER_OUT']);

            $table->string('ref_table', 50)->nullable(); // e.g., 'sales'
            $table->unsignedBigInteger('ref_id')->nullable(); // e.g., sale_id

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'created_at']);
            $table->index(['store_product_id', 'created_at']);
            $table->index(['type', 'created_at']);
            $table->index(['ref_table', 'ref_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
```

### 9. Shifts

**File**: `database/migrations/xxxx_create_shifts_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('register_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

            $table->enum('status', ['OPEN', 'CLOSED'])->default('OPEN');

            $table->unsignedInteger('opening_cash_rp')->default(0);
            $table->unsignedInteger('closing_cash_rp')->nullable();
            $table->unsignedInteger('expected_cash_rp')->nullable();
            $table->integer('difference_rp')->nullable(); // Can be negative

            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();

            $table->timestamps();

            $table->index(['register_id', 'status']);
            $table->index(['store_id', 'opened_at']);
            $table->index(['cashier_id', 'opened_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
```

### 10. Cash Movements

**File**: `database/migrations/xxxx_create_cash_movements_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('shift_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();

            $table->enum('type', ['IN', 'OUT']);
            $table->unsignedInteger('amount_rp');
            $table->text('note')->nullable();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['shift_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
    }
};
```

### 11. Sales

**File**: `database/migrations/xxxx_create_sales_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('register_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('shift_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

            $table->string('invoice_no', 50)->unique();
            $table->enum('status', ['COMPLETED', 'VOID', 'REFUNDED'])->default('COMPLETED');

            $table->unsignedInteger('subtotal_rp')->default(0);
            $table->unsignedInteger('discount_rp')->default(0);
            $table->unsignedInteger('tax_rp')->default(0);
            $table->unsignedInteger('total_rp')->default(0);

            $table->timestamps();

            $table->index(['store_id', 'created_at']);
            $table->index(['shift_id', 'created_at']);
            $table->index(['cashier_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
```

### 12. Sale Items

**File**: `database/migrations/xxxx_create_sale_items_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sale_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('store_product_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

            $table->unsignedBigInteger('qty_units'); // grams or items
            $table->unsignedInteger('price_per_unit_rp');
            $table->unsignedInteger('cost_per_unit_rp')->nullable();
            $table->unsignedInteger('subtotal_rp');

            $table->timestamps();

            $table->index('sale_id');
            $table->index('store_product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
```

### 13. Payments

**File**: `database/migrations/xxxx_create_payments_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sale_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();

            $table->enum('method', ['CASH', 'QRIS', 'TRANSFER', 'CARD', 'OTHER']);
            $table->unsignedInteger('amount_rp');
            $table->string('ref_no')->nullable(); // Reference number for non-cash

            $table->timestamps();

            $table->index('sale_id');
            $table->index(['method', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
```

## Run Migrations

```bash
php artisan migrate
```

## Verify Tables

```bash
php artisan db:show
php artisan db:table branches
php artisan db:table stores
# etc...
```

## Checklist

- [ ] All 13 migrations created
- [ ] Migrations run successfully
- [ ] Foreign keys properly defined
- [ ] Indexes created on frequently queried columns
- [ ] Soft deletes added where appropriate
- [ ] Unique constraints in place
- [ ] All tables visible in database

---

**Next Phase**: Models and Relationships (see `03-models-and-relationships.md`)
