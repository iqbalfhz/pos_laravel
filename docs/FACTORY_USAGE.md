# Model Factories Documentation

Comprehensive guide for using the POS system model factories with realistic Indonesian data.

## Overview

All factories are located in `database/factories/` and include:

- BranchFactory
- StoreFactory
- RegisterFactory
- ProductFactory
- StoreProductFactory
- ShiftFactory
- SaleFactory

## Factory Features

### 1. BranchFactory

Creates branch data with Indonesian city names and realistic addresses.

**Default Usage:**

```php
$branch = Branch::factory()->create();
// Creates: Cabang Jakarta, code: ABC, phone: 021-12345678
```

**States:**

```php
// Inactive branch
$branch = Branch::factory()->inactive()->create();
```

**Attributes:**

- `name`: Branch name with Indonesian city (e.g., "Cabang Jakarta")
- `code`: 3 uppercase letters (e.g., "JKT")
- `address`: Street address with city
- `phone`: Jakarta phone format (021-xxxxxxxx)
- `is_active`: Boolean (default: true)

---

### 2. StoreFactory

Creates store data with automatic branch creation and Indonesian naming.

**Default Usage:**

```php
$store = Store::factory()->create();
// Auto-creates a branch and links to it
```

**States:**

```php
// Inactive store
$store = Store::factory()->inactive()->create();

// Store for specific branch
$branch = Branch::factory()->create();
$store = Store::factory()->forBranch($branch->id)->create();
```

**Attributes:**

- `branch_id`: Auto-created or specified
- `name`: Store name (e.g., "Toko Pusat", "Toko Mall")
- `code`: 3 uppercase letters
- `address`: Full address
- `phone`: Phone number (021-xxxxxxxx)
- `receipt_header`: Company name and tagline
- `receipt_footer`: "Terima kasih atas kunjungan Anda\nSelamat berbelanja kembali"
- `is_active`: Boolean (default: true)

---

### 3. RegisterFactory

Creates register (cashier terminal) data with unique device IDs.

**Default Usage:**

```php
$register = Register::factory()->create();
// Auto-creates a store
```

**States:**

```php
// Inactive register
$register = Register::factory()->inactive()->create();

// Register for specific store
$store = Store::factory()->create();
$register = Register::factory()->forStore($store->id)->create();
```

**Attributes:**

- `store_id`: Auto-created or specified
- `name`: Register name (e.g., "Kasir 1", "Kasir 2")
- `device_id`: Unique ID (e.g., "REG-ABC-123")
- `is_active`: Boolean (default: true)

---

### 4. ProductFactory

Creates product data with common Indonesian grocery items.

**Default Usage:**

```php
$product = Product::factory()->create();
// Creates random product from Indonesian grocery list
```

**States:**

```php
// Weight-based product (sold by gram/kg)
$product = Product::factory()->weight()->create();

// Unit-based product (sold by piece)
$product = Product::factory()->each()->create();
```

**Sample Products:**

- Beras Premium (WEIGHT)
- Minyak Goreng (WEIGHT)
- Gula Pasir (WEIGHT)
- Mie Instan (EACH)
- Susu UHT (EACH)
- Sabun Mandi (EACH)

**Attributes:**

- `name`: Product name + brand (e.g., "Beras Premium ABC Corp")
- `sku`: Unique SKU (e.g., "SKU-ABC-1234")
- `barcode`: EAN-13 barcode
- `unit_type`: "WEIGHT" or "EACH"

---

### 5. StoreProductFactory

Creates store-specific product pricing with realistic Rupiah values.

**Default Usage:**

```php
$storeProduct = StoreProduct::factory()->create();
// Cost: Rp 10,000 - 200,000
// Price: Cost + 20-50% markup
```

**States:**

```php
// Low price range (Rp 10,000 - 50,000)
$storeProduct = StoreProduct::factory()->lowPrice()->create();

// High price range (Rp 200,000 - 500,000)
$storeProduct = StoreProduct::factory()->highPrice()->create();

// Inactive product
$storeProduct = StoreProduct::factory()->inactive()->create();

// Specific store and product
$storeProduct = StoreProduct::factory()
    ->forStoreAndProduct($storeId, $productId)
    ->create();
```

**Attributes:**

- `store_id`: Auto-created or specified
- `product_id`: Auto-created or specified
- `price_per_unit_rp`: Selling price (integer, in Rupiah)
- `cost_per_unit_rp`: Cost price (integer, in Rupiah)
- `is_active`: Boolean (default: true)

**Pricing Logic:**

- Low price: Rp 10,000 - 50,000 (cost) → Rp 12,000 - 75,000 (price)
- Regular: Rp 10,000 - 200,000 (cost) → Rp 12,000 - 300,000 (price)
- High price: Rp 200,000 - 500,000 (cost) → Rp 240,000 - 750,000 (price)

---

### 6. ShiftFactory

Creates shift data with realistic cash handling scenarios.

**Default Usage:**

```php
$shift = Shift::factory()->create();
// Creates OPEN shift with opening cash Rp 100,000 - 500,000
```

**States:**

```php
// Open shift (default)
$shift = Shift::factory()->open()->create();

// Closed shift
$shift = Shift::factory()->closed()->create();
// - Closed after 1-8 hours
// - Expected cash: opening + sales (Rp 500k - 5M)
// - Difference: -Rp 50k to +Rp 20k

// Shift with cash shortage
$shift = Shift::factory()->withShortage()->create();
// Shortage: -Rp 50,000 to -Rp 200,000

// Shift with cash overage
$shift = Shift::factory()->withOverage()->create();
// Overage: +Rp 50,000 to +Rp 200,000

// Specific store, register, and cashier
$shift = Shift::factory()
    ->forStoreRegisterCashier($storeId, $registerId, $cashierId)
    ->create();
```

**Attributes:**

- `store_id`: Auto-created or specified
- `register_id`: Auto-created or specified
- `cashier_id`: Auto-created or specified
- `status`: "OPEN" or "CLOSED"
- `opening_cash_rp`: Rp 100,000 - 500,000
- `closing_cash_rp`: Calculated (CLOSED only)
- `expected_cash_rp`: Calculated (CLOSED only)
- `difference_rp`: Calculated (CLOSED only)
- `opened_at`: DateTime (within last 7 days)
- `closed_at`: DateTime (CLOSED only)

---

### 7. SaleFactory

Creates sales data with realistic pricing, discounts, and tax calculations.

**Default Usage:**

```php
$sale = Sale::factory()->create();
// Subtotal: Rp 20,000 - 500,000
// Discount: 0-15%
// Tax: 10%
// Invoice: INV-2026-00001
```

**States:**

```php
// Completed sale (default)
$sale = Sale::factory()->completed()->create();

// Void sale
$sale = Sale::factory()->void()->create();

// Refunded sale
$sale = Sale::factory()->refunded()->create();

// No discount
$sale = Sale::factory()->noDiscount()->create();

// High discount (20-50%)
$sale = Sale::factory()->highDiscount()->create();

// Small amount (Rp 10,000 - 50,000)
$sale = Sale::factory()->smallAmount()->create();

// Large amount (Rp 500,000 - 2,000,000)
$sale = Sale::factory()->largeAmount()->create();

// For specific shift
$sale = Sale::factory()
    ->forShift($shiftId, $storeId, $registerId, $cashierId)
    ->create();
```

**Attributes:**

- `store_id`: Auto-created or specified
- `register_id`: Auto-created or specified
- `shift_id`: Auto-created or specified
- `cashier_id`: Auto-created or specified
- `invoice_no`: Unique (e.g., "INV-2026-00001")
- `status`: "COMPLETED", "VOID", or "REFUNDED"
- `subtotal_rp`: Sale subtotal (integer)
- `discount_rp`: Discount amount (integer)
- `tax_rp`: Tax amount (integer, 10%)
- `total_rp`: Final total (subtotal - discount + tax)

**Calculation Logic:**

```
subtotal = Rp 20,000 - 500,000
discount = 0-15% of subtotal
tax = 10% of (subtotal - discount)
total = subtotal - discount + tax
```

---

## Common Usage Patterns

### Creating a Complete Store Setup

```php
// 1. Create branch
$branch = Branch::factory()->create(['name' => 'Cabang Jakarta Selatan']);

// 2. Create stores under branch
$stores = Store::factory()
    ->count(3)
    ->forBranch($branch->id)
    ->create();

// 3. Create registers for each store
foreach ($stores as $store) {
    Register::factory()
        ->count(3)
        ->forStore($store->id)
        ->create();
}
```

### Creating Products with Store Pricing

```php
$store = Store::factory()->create();

// Create products
$products = Product::factory()->count(50)->create();

// Add pricing for each product in store
foreach ($products as $product) {
    StoreProduct::factory()
        ->forStoreAndProduct($store->id, $product->id)
        ->create();
}
```

### Creating a Daily Shift with Sales

```php
// Setup
$store = Store::factory()->create();
$register = Register::factory()->forStore($store->id)->create();
$cashier = User::factory()->create();

// Open shift
$shift = Shift::factory()
    ->forStoreRegisterCashier($store->id, $register->id, $cashier->id)
    ->open()
    ->create();

// Create sales during shift
Sale::factory()
    ->count(20)
    ->forShift($shift->id, $store->id, $register->id, $cashier->id)
    ->completed()
    ->create();

// Close shift
$shift->update([
    'status' => 'CLOSED',
    'closed_at' => now(),
    'expected_cash_rp' => $shift->opening_cash_rp + Sale::where('shift_id', $shift->id)->sum('total_rp'),
    'closing_cash_rp' => $shift->opening_cash_rp + Sale::where('shift_id', $shift->id)->sum('total_rp'),
    'difference_rp' => 0,
]);
```

### Creating Multiple Shifts Scenario

```php
$store = Store::factory()->create();
$register = Register::factory()->forStore($store->id)->create();

// Morning shift
$morningCashier = User::factory()->create(['name' => 'Budi']);
$morningShift = Shift::factory()
    ->forStoreRegisterCashier($store->id, $register->id, $morningCashier->id)
    ->closed()
    ->create();

// Afternoon shift
$afternoonCashier = User::factory()->create(['name' => 'Siti']);
$afternoonShift = Shift::factory()
    ->forStoreRegisterCashier($store->id, $register->id, $afternoonCashier->id)
    ->closed()
    ->create();

// Night shift (currently open)
$nightCashier = User::factory()->create(['name' => 'Ahmad']);
$nightShift = Shift::factory()
    ->forStoreRegisterCashier($store->id, $register->id, $nightCashier->id)
    ->open()
    ->create();
```

### Creating Realistic Sales Mix

```php
$shift = Shift::factory()->open()->create();

// Mix of sales
Sale::factory()->count(5)->smallAmount()->forShift(...)->create();      // Small purchases
Sale::factory()->count(10)->completed()->forShift(...)->create();        // Regular sales
Sale::factory()->count(3)->largeAmount()->forShift(...)->create();       // Large purchases
Sale::factory()->count(2)->highDiscount()->forShift(...)->create();      // Discounted sales
Sale::factory()->count(1)->void()->forShift(...)->create();              // Cancelled sale
```

---

## Testing Examples

See `tests/Feature/FactoryExamplesTest.php` for comprehensive usage examples and test patterns.

### Running Factory Tests

```bash
# Run all factory example tests
php artisan test --filter=FactoryExamplesTest

# Run specific test
php artisan test --filter=it_can_create_complete_sale_scenario
```

---

## Tips and Best Practices

1. **Use relationship methods**: Leverage `forBranch()`, `forStore()`, `forShift()` for cleaner code
2. **Chain states**: Combine multiple states like `->closed()->withShortage()`
3. **Realistic data**: Factories use Indonesian context (cities, addresses, phone formats)
4. **Price consistency**: StoreProduct ensures price > cost with realistic margins
5. **Date logic**: Shifts and sales use realistic date ranges
6. **Unique codes**: All codes (branch, store, SKU) are guaranteed unique
7. **Invoice numbers**: Sales get sequential invoice numbers per year

---

## Currency Format

All monetary values use Rupiah (Rp) as integers:

- Rp 10,000 → `10000`
- Rp 125,500 → `125500`
- Rp 1,250,000 → `1250000`

Prices are rounded to nearest 1,000 for realistic retail pricing.
