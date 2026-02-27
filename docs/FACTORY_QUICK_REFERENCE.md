# Factory Quick Reference

Quick reference for all POS model factories and their methods.

## BranchFactory

```php
Branch::factory()->create()                    // Create active branch
Branch::factory()->inactive()->create()        // Create inactive branch
Branch::factory()->count(5)->create()          // Create multiple branches
```

---

## StoreFactory

```php
Store::factory()->create()                     // Create store with auto-created branch
Store::factory()->inactive()->create()         // Create inactive store
Store::factory()->forBranch($id)->create()     // Create store for specific branch
```

---

## RegisterFactory

```php
Register::factory()->create()                  // Create register with auto-created store
Register::factory()->inactive()->create()      // Create inactive register
Register::factory()->forStore($id)->create()   // Create register for specific store
```

---

## ProductFactory

```php
Product::factory()->create()                   // Create product (random unit type)
Product::factory()->weight()->create()         // Create weight-based product
Product::factory()->each()->create()           // Create unit-based product
```

---

## StoreProductFactory

```php
StoreProduct::factory()->create()                              // Regular price (Rp 10k-200k)
StoreProduct::factory()->lowPrice()->create()                   // Low price (Rp 10k-50k)
StoreProduct::factory()->highPrice()->create()                  // High price (Rp 200k-500k)
StoreProduct::factory()->inactive()->create()                   // Inactive product
StoreProduct::factory()->forStoreAndProduct($sid, $pid)->create() // Specific store & product
```

---

## ShiftFactory

```php
Shift::factory()->create()                                      // Open shift
Shift::factory()->open()->create()                              // Open shift
Shift::factory()->closed()->create()                            // Closed shift
Shift::factory()->withShortage()->create()                      // Closed with shortage
Shift::factory()->withOverage()->create()                       // Closed with overage
Shift::factory()->forStoreRegisterCashier($s, $r, $c)->create() // Specific context
```

---

## SaleFactory

```php
Sale::factory()->create()                                       // Completed sale
Sale::factory()->completed()->create()                          // Completed sale
Sale::factory()->void()->create()                               // Void sale
Sale::factory()->refunded()->create()                           // Refunded sale
Sale::factory()->noDiscount()->create()                         // No discount
Sale::factory()->highDiscount()->create()                       // 20-50% discount
Sale::factory()->smallAmount()->create()                        // Rp 10k-50k
Sale::factory()->largeAmount()->create()                        // Rp 500k-2M
Sale::factory()->forShift($sh, $st, $r, $c)->create()          // Specific shift
```

---

## Common Patterns

### Complete Store Setup

```php
$branch = Branch::factory()->create();
$store = Store::factory()->forBranch($branch->id)->create();
$register = Register::factory()->forStore($store->id)->create();
```

### Product Catalog

```php
$products = Product::factory()->count(50)->create();
foreach ($products as $product) {
    StoreProduct::factory()
        ->forStoreAndProduct($store->id, $product->id)
        ->create();
}
```

### Daily Operations

```php
$shift = Shift::factory()
    ->forStoreRegisterCashier($store->id, $register->id, $cashier->id)
    ->open()
    ->create();

Sale::factory()
    ->count(20)
    ->forShift($shift->id, $store->id, $register->id, $cashier->id)
    ->create();
```

---

## Price Ranges (in Rupiah)

| Factory         | Low         | Regular     | High        |
| --------------- | ----------- | ----------- | ----------- |
| StoreProduct    | 10k - 50k   | 10k - 200k  | 200k - 500k |
| Shift (opening) | 100k - 500k | 100k - 500k | 100k - 500k |
| Sale            | 10k - 50k   | 20k - 500k  | 500k - 2M   |

---

## Unit Types

- `WEIGHT` - Sold by gram/kilogram (Beras, Gula, Minyak, etc.)
- `EACH` - Sold by unit/piece (Mie Instan, Sabun, Susu, etc.)

---

## Status Values

### Shift

- `OPEN` - Currently active
- `CLOSED` - Completed

### Sale

- `COMPLETED` - Successful sale
- `VOID` - Cancelled sale
- `REFUNDED` - Refunded sale

---

## Data Seeding

```bash
# Run factory demo seeder
php artisan db:seed --class=FactoryDemoSeeder

# Run in tinker
php artisan tinker
> Branch::factory()->count(3)->create();
> Store::factory()->count(5)->create();
```

---

## Testing

```bash
# Run factory example tests
php artisan test --filter=FactoryExamplesTest

# Run specific test
php artisan test --filter=it_can_create_complete_sale_scenario
```

---

## Files Created

- `database/factories/BranchFactory.php`
- `database/factories/StoreFactory.php`
- `database/factories/RegisterFactory.php`
- `database/factories/ProductFactory.php`
- `database/factories/StoreProductFactory.php`
- `database/factories/ShiftFactory.php`
- `database/factories/SaleFactory.php`
- `tests/Feature/FactoryExamplesTest.php`
- `database/seeders/FactoryDemoSeeder.php`
- `docs/FACTORY_USAGE.md` (full documentation)

---

## Indonesian Context

All factories use realistic Indonesian data:

- **Cities**: Jakarta, Surabaya, Bandung, Medan, Semarang, etc.
- **Phone**: 021-xxxxxxxx (Jakarta format)
- **Currency**: Rupiah (IDR) as integers
- **Products**: Common Indonesian grocery items
- **Naming**: "Cabang", "Toko", "Kasir" conventions
