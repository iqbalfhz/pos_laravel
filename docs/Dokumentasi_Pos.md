# Dokumentasi POS Laravel + Filament

Target sistem:

- **1 Branch** (mis. Tangcity Mall)
- Di dalam Branch terdapat beberapa **Store** (Toko A, Toko B, Toko C)
- Tiap Store punya **produk & stok sendiri**
- Tiap Store minimal punya **1 kasir / 1 register** (bisa ditambah nanti)
- Produk bisa **WEIGHT (per gram)** dan **EACH (per item)**
- Laporan bisa diexport **per store** maupun **gabungan semua store** (master), sesuai role

---

## 1) Plugin yang digunakan

### 1.1 Wajib (production-ready untuk toko rame)

1. **Role & Permission**
    - `spatie/laravel-permission`
    - `bezhanSalleh/filament-shield`

2. **Audit / Activity Log**
    - `spatie/laravel-activitylog`

3. **Export Excel / Import**
    - `maatwebsite/excel`

4. **Export PDF (pilih salah satu)**
    - **Rekomendasi “maksimal”**: `spatie/laravel-pdf`
    - **Alternatif ringan**: `barryvdh/laravel-dompdf`

### 1.2 Opsional (disarankan)

5. **Chart Dashboard**
    - `leandrocfe/filament-apex-charts`

6. **Profile / Change Password / 2FA**
    - `jeffgreco13/filament-breezy`

> Catatan: plugin menyediakan fondasi (permission, audit, export). Logic POS (cart, shift, stok, locking, invoice) dibangun di aplikasi.

---

## 2) 4 poin implementasi utama

### (1) Struktur Filament (menu & modul)

Gunakan **1 panel** agar sederhana, lalu batasi akses menu berdasarkan role.

**POS**

- POS Page (custom page): scan/search produk, input gram/unit, cart, checkout

**Operasional**

- Shifts (open/close)
- Cash In/Out (per shift)
- Void / Refund (role supervisor/admin)

**Inventory**

- Store Products (produk yang dijual per store, termasuk harga)
- Inventory (stok)
- Stock Movements (audit stok)

**Master**

- Branches
- Stores
- Registers
- Products (master global)
- Users + Roles/Permissions

**Reports**

- Sales Report (filter: tanggal, store, kasir, shift) + Export PDF/Excel
- Shift Report + Export
- Inventory Report + Export

**Konsep laporan (per store vs master):**

- **Cashier**: otomatis terkunci ke 1 store (hanya export store-nya)
- **Admin/Owner**: bisa pilih store tertentu atau **All stores**

---

### (2) Instalasi Filament & plugin (urutan aman)

#### Filament

```bash
composer require filament/filament
php artisan filament:install --panels
```

#### Role/Permission

```bash
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

#### Filament Shield

```bash
composer require bezhansalleh/filament-shield
php artisan shield:setup
```

#### Activity Log

```bash
composer require spatie/laravel-activitylog
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"
php artisan migrate
```

#### Excel

```bash
composer require maatwebsite/excel
```

#### PDF (pilih satu)

Rekomendasi (hasil terbaik):

```bash
composer require spatie/laravel-pdf
```

Alternatif ringan:

```bash
composer require barryvdh/laravel-dompdf
```

#### Opsional

```bash
composer require leandrocfe/filament-apex-charts
composer require jeffgreco13/filament-breezy
php artisan breezy:install
```

---

### (3) Arsitektur tabel (ringkas)

- `branches` (lokasi besar / area)
- `stores` (Toko A/B/C di dalam branch)
- `registers` (mesin kasir per store)
- `users` (tambahan `store_id` nullable)

Produk & stok per store:

- `products` (master global)
- `store_products` (produk yang dijual di store + harga + HPP)
- `inventories` (stok per store_product)
- `stock_movements` (audit stok)

Operasional kasir:

- `shifts` (open/close kas)
- `cash_movements` (cash in/out)

Penjualan:

- `sales`
- `sale_items` (qty dalam unit: gram/unit)
- `payments` (split payment)

Konvensi:

- Uang pakai integer: `*_rp`
- Qty pakai integer unit: `*_units` (WEIGHT=gram, EACH=unit)

---

### (4) Relasi & scoping akses data

Relasi inti:

- Branch hasMany Stores
- Store hasMany Registers, StoreProducts, Sales, Shifts
- Product hasMany StoreProducts
- StoreProduct hasOne Inventory, hasMany SaleItems, hasMany StockMovements
- Sale hasMany SaleItems, hasMany Payments

Scoping akses data:

- **cashier**: query dibatasi `store_id = auth()->user()->store_id`
- **admin/owner**: bebas pilih store/branch (bisa All stores)

Implementasi umum:

- Policy/Gate (Shield) + filter query di Resource/Page

---

## 3) Migration schema (production-ready)

> Catatan: potongan di bawah adalah skema inti. Buat file migration sesuai urutan.

### 3.1 branches

```php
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
```

### 3.2 stores

```php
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
```

### 3.3 add store_id to users

```php
Schema::table('users', function (Blueprint $table) {
    $table->foreignId('store_id')->nullable()->after('id')
        ->constrained('stores')->cascadeOnUpdate()->nullOnDelete();
    $table->index('store_id');
});
```

### 3.4 registers

```php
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
```

### 3.5 products (master global)

```php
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
```

### 3.6 store_products (harga per store)

```php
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
```

### 3.7 inventories (stok per store_product)

```php
Schema::create('inventories', function (Blueprint $table) {
    $table->id();
    $table->foreignId('store_product_id')->constrained()
        ->cascadeOnUpdate()->cascadeOnDelete();

    $table->unsignedBigInteger('stock_units')->default(0);
    $table->timestamps();

    $table->unique('store_product_id');
});
```

### 3.8 stock_movements (audit stok)

```php
Schema::create('stock_movements', function (Blueprint $table) {
    $table->id();

    $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
    $table->foreignId('store_product_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

    $table->bigInteger('qty_units');
    $table->enum('type', ['SALE','PURCHASE','ADJUSTMENT','RETURN','TRANSFER_IN','TRANSFER_OUT']);

    $table->string('ref_table', 50)->nullable();
    $table->unsignedBigInteger('ref_id')->nullable();

    $table->foreignId('created_by')->nullable()->constrained('users')
        ->cascadeOnUpdate()->nullOnDelete();

    $table->text('note')->nullable();
    $table->timestamps();

    $table->index(['store_id', 'created_at']);
    $table->index(['store_product_id', 'created_at']);
    $table->index(['type', 'created_at']);
    $table->index(['ref_table', 'ref_id']);
});
```

### 3.9 shifts

```php
Schema::create('shifts', function (Blueprint $table) {
    $table->id();

    $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
    $table->foreignId('register_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
    $table->foreignId('cashier_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

    $table->enum('status', ['OPEN','CLOSED'])->default('OPEN');

    $table->unsignedInteger('opening_cash_rp')->default(0);
    $table->unsignedInteger('closing_cash_rp')->nullable();
    $table->unsignedInteger('expected_cash_rp')->nullable();
    $table->integer('difference_rp')->nullable();

    $table->timestamp('opened_at')->useCurrent();
    $table->timestamp('closed_at')->nullable();

    $table->timestamps();

    $table->index(['register_id', 'status']);
    $table->index(['store_id', 'opened_at']);
    $table->index(['cashier_id', 'opened_at']);
});
```

### 3.10 sales

```php
Schema::create('sales', function (Blueprint $table) {
    $table->id();

    $table->foreignId('store_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
    $table->foreignId('register_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
    $table->foreignId('shift_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
    $table->foreignId('cashier_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

    $table->string('invoice_no', 50)->unique();
    $table->enum('status', ['COMPLETED','VOID','REFUNDED'])->default('COMPLETED');

    $table->unsignedInteger('subtotal_rp')->default(0);
    $table->unsignedInteger('discount_rp')->default(0);
    $table->unsignedInteger('tax_rp')->default(0);
    $table->unsignedInteger('total_rp')->default(0);

    $table->timestamps();

    $table->index(['store_id', 'created_at']);
    $table->index(['shift_id', 'created_at']);
    $table->index(['cashier_id', 'created_at']);
});
```

### 3.11 sale_items

```php
Schema::create('sale_items', function (Blueprint $table) {
    $table->id();

    $table->foreignId('sale_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
    $table->foreignId('store_product_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

    $table->unsignedBigInteger('qty_units');
    $table->unsignedInteger('price_per_unit_rp');
    $table->unsignedInteger('cost_per_unit_rp')->nullable();
    $table->unsignedInteger('subtotal_rp');

    $table->timestamps();

    $table->index('sale_id');
    $table->index('store_product_id');
});
```

### 3.12 payments

```php
Schema::create('payments', function (Blueprint $table) {
    $table->id();

    $table->foreignId('sale_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();

    $table->enum('method', ['CASH','QRIS','TRANSFER','CARD','OTHER']);
    $table->unsignedInteger('amount_rp');
    $table->string('ref_no')->nullable();

    $table->timestamps();

    $table->index('sale_id');
    $table->index(['method', 'created_at']);
});
```

### 3.13 cash_movements

```php
Schema::create('cash_movements', function (Blueprint $table) {
    $table->id();

    $table->foreignId('shift_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();

    $table->enum('type', ['IN','OUT']);
    $table->unsignedInteger('amount_rp');
    $table->text('note')->nullable();

    $table->foreignId('approved_by')->nullable()->constrained('users')
        ->cascadeOnUpdate()->nullOnDelete();

    $table->timestamps();

    $table->index(['shift_id', 'created_at']);
    $table->index(['type', 'created_at']);
});
```

---

## 4) Catatan produksi (best practice)

- Selalu simpan uang dalam integer (`*_rp`) untuk menghindari masalah pembulatan.
- Selalu simpan berat/qty dalam integer unit (`*_units`) (WEIGHT=gram).
- Untuk checkout, gunakan `DB::transaction()` + `lockForUpdate()` pada `inventories` untuk menghindari race condition pada multi kasir.
- Semua perubahan stok harus melalui `stock_movements` (audit wajib).

---

## 5) Next step (disarankan)

1. Seeder awal: branch Tangcity, store A/B/C, register per store, user kasir per store.
2. Implementasi invoice number generator: `STORECODE-YYYYMMDD-XXXX`.
3. Implementasi checkout service yang:
    - validasi shift OPEN
    - lock inventory
    - kurangi stok
    - tulis stock_movements
    - simpan sale, sale_items, payments

4. Implementasi laporan dengan filter lengkap + export PDF/Excel.
5. Testing menyeluruh (kasus edge case, multi kasir, dll).
6. Deployment ke server production dengan konfigurasi yang aman dan optimal.
