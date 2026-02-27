# Factory Implementation Summary

## Overview

Successfully implemented comprehensive model factories for the POS system with realistic Indonesian data. All factories include multiple states for different testing scenarios and follow Laravel best practices.

## ✅ Completed Implementations

### 1. BranchFactory

**Location**: `database/factories/BranchFactory.php`

**Features**:

- Indonesian city names (Jakarta, Surabaya, Bandung, Medan, etc.)
- 3-letter unique branch codes
- Realistic addresses and phone numbers
- Active/inactive states

**Default Output**:

```
Branch: Cabang Depok (VXN)
```

**States**: `inactive()`

---

### 2. StoreFactory

**Location**: `database/factories/StoreFactory.php`

**Features**:

- Auto-creates branch or accepts existing branch_id
- Indonesian location names (Pusat, Utara, Mall, Plaza, etc.)
- Receipt header/footer with Indonesian text
- 3-letter unique store codes

**States**: `inactive()`, `forBranch($id)`

---

### 3. RegisterFactory

**Location**: `database/factories/RegisterFactory.php`

**Features**:

- Auto-creates store or accepts existing store_id
- Sequential register naming (Kasir 1, Kasir 2, etc.)
- Unique device IDs (REG-ABC-123 format)

**States**: `inactive()`, `forStore($id)`

---

### 4. ProductFactory

**Location**: `database/factories/ProductFactory.php`

**Features**:

- 15 common Indonesian grocery items
- Realistic product names with brand variations
- Unique SKU codes (SKU-ABC-1234 format)
- EAN-13 barcodes
- Weight-based and unit-based products

**Sample Output**:

```
Product: Shampo Morissette Ltd - SKU-TSV-8378 [EACH]
```

**States**: `weight()`, `each()`

**Product Categories**:

- WEIGHT: Beras, Minyak Goreng, Gula Pasir, Tepung Terigu, Kopi Bubuk, Detergen
- EACH: Teh Celup, Susu UHT, Telur Ayam, Roti Tawar, Mie Instan, Sabun Mandi, Shampo, Pasta Gigi, Air Mineral

---

### 5. StoreProductFactory

**Location**: `database/factories/StoreProductFactory.php`

**Features**:

- Auto-creates store and product or accepts existing IDs
- Realistic Rupiah pricing (10,000 - 500,000)
- Intelligent markup calculation (20-50%)
- Price ranges for different scenarios

**States**: `inactive()`, `lowPrice()`, `highPrice()`, `forStoreAndProduct($storeId, $productId)`

**Pricing Logic**:

- Cost: Rp 10,000 - 200,000
- Markup: 20-50%
- Price: Automatically calculated with realistic rounding

---

### 6. ShiftFactory

**Location**: `database/factories/ShiftFactory.php`

**Features**:

- Open and closed shift states
- Realistic cash handling (Rp 100,000 - 500,000 opening cash)
- Automatic date ranges (last 7 days)
- Cash shortage/overage scenarios
- Proper cash calculations

**States**:

- `open()` - Default, currently active shift
- `closed()` - Completed shift with all cash calculations
- `withShortage()` - Closed shift with cash shortage (Rp 50k-200k short)
- `withOverage()` - Closed shift with cash overage (Rp 50k-200k over)
- `forStoreRegisterCashier($s, $r, $c)` - Specific context

**Cash Calculations**:

- Expected = Opening + Sales (Rp 500k - 5M)
- Difference = -Rp 50k to +Rp 20k (realistic variance)

---

### 7. SaleFactory

**Location**: `database/factories/SaleFactory.php`

**Features**:

- Unique invoice numbers (INV-2026-00001 format)
- Realistic pricing (Rp 20,000 - 500,000)
- Automatic discount calculation (0-15%)
- Tax calculation (10% of subtotal - discount)
- Multiple sale states

**Sample Output**:

```
Sale: INV-2026-57851 - Rp 177,000 [COMPLETED]
```

**States**:

- `completed()` - Successful sale (default)
- `void()` - Cancelled sale
- `refunded()` - Refunded sale
- `noDiscount()` - Sale without discount
- `highDiscount()` - 20-50% discount
- `smallAmount()` - Rp 10k-50k
- `largeAmount()` - Rp 500k-2M
- `forShift($sh, $st, $r, $c)` - Specific shift context

**Calculation Formula**:

```
subtotal = Rp 20,000 - 500,000
discount = 0-15% of subtotal
tax = 10% of (subtotal - discount)
total = subtotal - discount + tax
```

---

## 📝 Additional Files Created

### 1. Test Examples

**File**: `tests/Feature/FactoryExamplesTest.php`

Comprehensive test suite demonstrating:

- Individual factory usage
- Factory states and variations
- Complete scenario testing
- Relationship testing
- Realistic daily operations simulation

**Contains 15+ test cases** covering all factories and their states.

---

### 2. Demo Seeder

**File**: `database/seeders/FactoryDemoSeeder.php`

Production-ready seeder that creates:

- 3 branches in major Indonesian cities
- 2-3 stores per branch
- 2-4 registers per store
- 100 products
- 30-50 products per store with pricing
- 15 cashiers
- 3-5 shifts per register
- 10-30 sales per closed shift

**Features**:

- Realistic data distribution (80% closed shifts, 20% open)
- Mixed sale types (60% regular, 20% small, 10% large, 5% discounted, 5% void)
- Progress output with beautiful console tables
- Sales statistics summary

---

### 3. Documentation

**Files**:

- `docs/FACTORY_USAGE.md` - Complete usage guide with examples
- `docs/FACTORY_QUICK_REFERENCE.md` - Quick reference card

**Comprehensive documentation includes**:

- Factory features and attributes
- All available states
- Common usage patterns
- Price ranges and calculations
- Indonesian context and conventions
- Testing examples
- Troubleshooting tips

---

## 🔧 Model Updates

Added `HasFactory` trait to all models:

- `app/Models/Branch.php`
- `app/Models/Store.php`
- `app/Models/Register.php`
- `app/Models/Product.php`
- `app/Models/StoreProduct.php`
- `app/Models/Shift.php`
- `app/Models/Sale.php`

---

## 🌏 Indonesian Context Features

All factories use realistic Indonesian data:

1. **Geography**: Jakarta, Surabaya, Bandung, Medan, Semarang, Makassar, Palembang, Tangerang, Depok, Bekasi

2. **Language**:
    - "Cabang" (Branch)
    - "Toko" (Store)
    - "Kasir" (Cashier)
    - "Terima kasih atas kunjungan Anda" (Thank you for your visit)

3. **Phone Format**: 021-XXXXXXXX (Jakarta area code)

4. **Currency**: Rupiah (IDR) as integers, rounded to nearest 1,000

5. **Products**: Common Indonesian grocery items (Beras, Minyak Goreng, Gula Pasir, etc.)

---

## 📊 Realistic Data Ranges

| Entity       | Range                | Notes                   |
| ------------ | -------------------- | ----------------------- |
| Branch Code  | 3 letters            | Unique, uppercase       |
| Store Code   | 3 letters            | Unique, uppercase       |
| Device ID    | REG-ABC-123          | Unique format           |
| SKU          | SKU-ABC-1234         | Unique format           |
| Barcode      | EAN-13               | Valid checksum          |
| Invoice No   | INV-YYYY-NNNNN       | Year + 5-digit number   |
| Cost Price   | Rp 10,000 - 500,000  | Realistic retail costs  |
| Sale Price   | Cost × 1.2 - 1.5     | 20-50% markup           |
| Opening Cash | Rp 100,000 - 500,000 | Typical register float  |
| Sale Amount  | Rp 20,000 - 500,000  | Average transaction     |
| Tax Rate     | 10%                  | Standard Indonesian VAT |
| Discount     | 0-15% (default)      | Typical retail discount |

---

## 🧪 Testing

### Run Factory Tests

```bash
# All tests
php artisan test --filter=FactoryExamplesTest

# Specific test
php artisan test --filter=it_can_create_complete_sale_scenario
```

### Test in Tinker

```bash
php artisan tinker
```

```php
// Test individual factories
$branch = Branch::factory()->make();
$product = Product::factory()->make();
$sale = Sale::factory()->make();

// Create with database
$branch = Branch::factory()->create();
$store = Store::factory()->forBranch($branch->id)->create();
```

### Run Demo Seeder

```bash
php artisan db:seed --class=FactoryDemoSeeder
```

---

## 💡 Usage Examples

### Simple Creation

```php
// Auto-create all relationships
$sale = Sale::factory()->create();
```

### Complete Scenario

```php
$branch = Branch::factory()->create();
$store = Store::factory()->forBranch($branch->id)->create();
$register = Register::factory()->forStore($store->id)->create();
$cashier = User::factory()->create();

$shift = Shift::factory()
    ->forStoreRegisterCashier($store->id, $register->id, $cashier->id)
    ->open()
    ->create();

Sale::factory()
    ->count(20)
    ->forShift($shift->id, $store->id, $register->id, $cashier->id)
    ->create();
```

### Mixed Sales

```php
Sale::factory()->count(5)->smallAmount()->create();
Sale::factory()->count(10)->completed()->create();
Sale::factory()->count(3)->largeAmount()->create();
Sale::factory()->count(2)->highDiscount()->create();
Sale::factory()->count(1)->void()->create();
```

---

## ✅ Verification

All factories have been tested and verified:

```
✅ BranchFactory - Working
   Output: Branch: Cabang Depok (VXN)

✅ ProductFactory - Working
   Output: Product: Shampo Morissette Ltd - SKU-TSV-8378 [EACH]

✅ SaleFactory - Working
   Output: Sale: INV-2026-57851 - Rp 177,000 [COMPLETED]

✅ All factories operational
```

---

## 📦 Files Modified/Created

**Modified (7 files)**:

- `app/Models/Branch.php` - Added HasFactory trait
- `app/Models/Store.php` - Added HasFactory trait
- `app/Models/Register.php` - Added HasFactory trait
- `app/Models/Product.php` - Added HasFactory trait
- `app/Models/StoreProduct.php` - Added HasFactory trait
- `app/Models/Shift.php` - Added HasFactory trait
- `app/Models/Sale.php` - Added HasFactory trait

**Created (12 files)**:

- `database/factories/BranchFactory.php` - Complete implementation
- `database/factories/StoreFactory.php` - Complete implementation
- `database/factories/RegisterFactory.php` - Complete implementation
- `database/factories/ProductFactory.php` - Complete implementation
- `database/factories/StoreProductFactory.php` - Complete implementation
- `database/factories/ShiftFactory.php` - Complete implementation
- `database/factories/SaleFactory.php` - Complete implementation
- `tests/Feature/FactoryExamplesTest.php` - Comprehensive test suite
- `database/seeders/FactoryDemoSeeder.php` - Production-ready demo seeder
- `docs/FACTORY_USAGE.md` - Complete usage documentation
- `docs/FACTORY_QUICK_REFERENCE.md` - Quick reference guide
- `docs/FACTORY_IMPLEMENTATION_SUMMARY.md` - This file

---

## 🎯 Key Benefits

1. **Realistic Data**: All factories generate contextually appropriate Indonesian data
2. **Flexible Testing**: Multiple states for different test scenarios
3. **Relationship Support**: Easy creation of related models
4. **Production-Ready**: Can be used for demos and development data
5. **Well Documented**: Comprehensive documentation and examples
6. **Type-Safe**: Proper return types and parameter hints
7. **Maintainable**: Clear, readable code with comments
8. **Tested**: Verified working with example test suite

---

## 🚀 Next Steps

You can now:

1. Run tests: `php artisan test --filter=FactoryExamplesTest`
2. Generate demo data: `php artisan db:seed --class=FactoryDemoSeeder`
3. Use in your own tests
4. Extend with additional states as needed
5. Customize for specific scenarios

---

**Factory Implementation Completed Successfully** ✅

All 7 factories implemented with realistic Indonesian data, comprehensive testing, and full documentation.
