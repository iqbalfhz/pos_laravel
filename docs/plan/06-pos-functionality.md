# Phase 6: POS Functionality and Checkout Logic

## Overview

Implement the core POS functionality:

1. Custom POS page for cashiers
2. Product search and cart management
3. Checkout service with transaction handling
4. Invoice number generation
5. Stock locking and reduction
6. Receipt generation

## Architecture

### Components

1. **POS Page** - Custom Filament page for the POS interface
2. **Checkout Service** - Business logic for processing sales
3. **Invoice Generator** - Generates unique invoice numbers
4. **Receipt Generator** - Creates printable receipts

## Implementation

### 1. Invoice Generator Service

**File**: `app/Services/InvoiceGenerator.php`

```php
<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Store;
use Illuminate\Support\Facades\DB;

class InvoiceGenerator
{
    /**
     * Generate invoice number: STORECODE-YYYYMMDD-XXXX
     */
    public function generate(Store $store): string
    {
        $date = now()->format('Ymd');
        $prefix = $store->code . '-' . $date;

        // Get last invoice number for today
        $lastInvoice = Sale::where('invoice_no', 'LIKE', $prefix . '%')
            ->orderBy('invoice_no', 'desc')
            ->lockForUpdate()
            ->first();

        if ($lastInvoice) {
            // Extract sequence number and increment
            $lastSequence = (int) substr($lastInvoice->invoice_no, -4);
            $newSequence = $lastSequence + 1;
        } else {
            $newSequence = 1;
        }

        // Format: TEA-20260211-0001
        return $prefix . '-' . str_pad($newSequence, 4, '0', STR_PAD_LEFT);
    }
}
```

### 2. Checkout Service

**File**: `app/Services/CheckoutService.php`

```php
<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Payment;
use App\Models\StockMovement;
use App\Models\Inventory;
use App\Models\Shift;
use App\Models\StoreProduct;
use Illuminate\Support\Facades\DB;
use Exception;

class CheckoutService
{
    public function __construct(
        protected InvoiceGenerator $invoiceGenerator
    ) {}

    /**
     * Process checkout
     *
     * @param array $data Checkout data
     * @return Sale
     * @throws Exception
     */
    public function process(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            // 1. Validate shift is open
            $shift = Shift::findOrFail($data['shift_id']);
            if (!$shift->isOpen()) {
                throw new Exception('Shift is not open. Please open a shift first.');
            }

            // 2. Validate and lock inventory
            $this->validateAndLockInventory($data['items']);

            // 3. Generate invoice number
            $invoiceNo = $this->invoiceGenerator->generate($shift->store);

            // 4. Calculate totals
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $subtotal += $item['subtotal_rp'];
            }

            $discount = $data['discount_rp'] ?? 0;
            $tax = $data['tax_rp'] ?? 0;
            $total = $subtotal - $discount + $tax;

            // 5. Create sale
            $sale = Sale::create([
                'store_id' => $shift->store_id,
                'register_id' => $shift->register_id,
                'shift_id' => $shift->id,
                'cashier_id' => $shift->cashier_id,
                'invoice_no' => $invoiceNo,
                'status' => 'COMPLETED',
                'subtotal_rp' => $subtotal,
                'discount_rp' => $discount,
                'tax_rp' => $tax,
                'total_rp' => $total,
            ]);

            // 6. Create sale items and reduce stock
            foreach ($data['items'] as $itemData) {
                $this->createSaleItem($sale, $itemData);
                $this->reduceStock($sale, $itemData);
            }

            // 7. Create payments
            foreach ($data['payments'] as $paymentData) {
                Payment::create([
                    'sale_id' => $sale->id,
                    'method' => $paymentData['method'],
                    'amount_rp' => $paymentData['amount_rp'],
                    'ref_no' => $paymentData['ref_no'] ?? null,
                ]);
            }

            return $sale->load(['items.storeProduct.product', 'payments']);
        });
    }

    /**
     * Validate inventory and lock for update
     */
    protected function validateAndLockInventory(array $items): void
    {
        foreach ($items as $item) {
            $inventory = Inventory::where('store_product_id', $item['store_product_id'])
                ->lockForUpdate()
                ->first();

            if (!$inventory) {
                throw new Exception("Inventory not found for product.");
            }

            if (!$inventory->hasStock($item['qty_units'])) {
                $storeProduct = StoreProduct::find($item['store_product_id']);
                throw new Exception("Insufficient stock for {$storeProduct->product->name}. Available: {$inventory->stock_units}");
            }
        }
    }

    /**
     * Create sale item
     */
    protected function createSaleItem(Sale $sale, array $itemData): SaleItem
    {
        return SaleItem::create([
            'sale_id' => $sale->id,
            'store_product_id' => $itemData['store_product_id'],
            'qty_units' => $itemData['qty_units'],
            'price_per_unit_rp' => $itemData['price_per_unit_rp'],
            'cost_per_unit_rp' => $itemData['cost_per_unit_rp'] ?? null,
            'subtotal_rp' => $itemData['subtotal_rp'],
        ]);
    }

    /**
     * Reduce stock and create stock movement
     */
    protected function reduceStock(Sale $sale, array $itemData): void
    {
        $inventory = Inventory::where('store_product_id', $itemData['store_product_id'])->first();
        $inventory->reduceStock($itemData['qty_units']);

        // Create stock movement audit
        StockMovement::create([
            'store_id' => $sale->store_id,
            'store_product_id' => $itemData['store_product_id'],
            'qty_units' => -$itemData['qty_units'], // Negative for sale
            'type' => 'SALE',
            'ref_table' => 'sales',
            'ref_id' => $sale->id,
            'created_by' => $sale->cashier_id,
            'note' => "Sale #{$sale->invoice_no}",
        ]);
    }

    /**
     * Void a sale
     */
    public function void(Sale $sale, string $reason): Sale
    {
        if ($sale->status !== 'COMPLETED') {
            throw new Exception('Only completed sales can be voided.');
        }

        return DB::transaction(function () use ($sale, $reason) {
            // Restore stock
            foreach ($sale->items as $item) {
                $inventory = Inventory::where('store_product_id', $item->store_product_id)
                    ->lockForUpdate()
                    ->first();

                $inventory->addStock($item->qty_units);

                // Create stock movement audit
                StockMovement::create([
                    'store_id' => $sale->store_id,
                    'store_product_id' => $item->store_product_id,
                    'qty_units' => $item->qty_units, // Positive for return
                    'type' => 'RETURN',
                    'ref_table' => 'sales',
                    'ref_id' => $sale->id,
                    'created_by' => auth()->id(),
                    'note' => "Void sale #{$sale->invoice_no}: {$reason}",
                ]);
            }

            // Update sale status
            $sale->update(['status' => 'VOID']);

            return $sale;
        });
    }
}
```

### 3. POS Page (Livewire Component)

**Generate the page:**

```bash
php artisan make:filament-page POS --type=custom
```

**File**: `app/Filament/Pages/POS.php`

```php
<?php

namespace App\Filament\Pages;

use App\Models\StoreProduct;
use App\Models\Shift;
use App\Models\Register;
use App\Services\CheckoutService;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class POS extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';
    protected static ?string $navigationGroup = 'POS';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.p-o-s';

    public $cart = [];
    public $search = '';
    public $selectedShift = null;
    public $paymentMethod = 'CASH';
    public $amountPaid = 0;

    public function mount(): void
    {
        // Check if user has an open shift
        $this->selectedShift = Shift::where('cashier_id', Auth::id())
            ->where('status', 'OPEN')
            ->latest()
            ->first();

        if (!$this->selectedShift) {
            Notification::make()
                ->warning()
                ->title('No Open Shift')
                ->body('Please open a shift before using POS.')
                ->persistent()
                ->send();
        }
    }

    public function searchProduct(): void
    {
        $storeId = Auth::user()->store_id;

        $products = StoreProduct::with('product', 'inventory')
            ->where('store_id', $storeId)
            ->where('is_active', true)
            ->whereHas('product', function ($query) {
                $query->where('name', 'LIKE', "%{$this->search}%")
                    ->orWhere('barcode', $this->search)
                    ->orWhere('sku', $this->search);
            })
            ->get();

        if ($products->count() === 1) {
            $this->addToCart($products->first());
        }
    }

    public function addToCart(StoreProduct $storeProduct): void
    {
        $key = $storeProduct->id;

        if (isset($this->cart[$key])) {
            $this->cart[$key]['qty_units'] += 1;
        } else {
            $this->cart[$key] = [
                'store_product_id' => $storeProduct->id,
                'product_name' => $storeProduct->product->name,
                'unit_type' => $storeProduct->product->unit_type,
                'price_per_unit_rp' => $storeProduct->price_per_unit_rp,
                'cost_per_unit_rp' => $storeProduct->cost_per_unit_rp,
                'qty_units' => 1,
                'subtotal_rp' => $storeProduct->price_per_unit_rp,
            ];
        }

        $this->updateCartTotal($key);
        $this->search = '';
    }

    public function updateQuantity($key, $qty): void
    {
        if ($qty <= 0) {
            unset($this->cart[$key]);
        } else {
            $this->cart[$key]['qty_units'] = $qty;
            $this->updateCartTotal($key);
        }
    }

    protected function updateCartTotal($key): void
    {
        $this->cart[$key]['subtotal_rp'] =
            $this->cart[$key]['qty_units'] * $this->cart[$key]['price_per_unit_rp'];
    }

    public function removeFromCart($key): void
    {
        unset($this->cart[$key]);
    }

    public function getCartTotalProperty(): int
    {
        return array_sum(array_column($this->cart, 'subtotal_rp'));
    }

    public function checkout(): void
    {
        if (empty($this->cart)) {
            Notification::make()
                ->warning()
                ->title('Empty Cart')
                ->body('Please add items to cart before checkout.')
                ->send();
            return;
        }

        if (!$this->selectedShift) {
            Notification::make()
                ->danger()
                ->title('No Open Shift')
                ->body('Please open a shift first.')
                ->send();
            return;
        }

        try {
            $checkoutService = app(CheckoutService::class);

            $sale = $checkoutService->process([
                'shift_id' => $this->selectedShift->id,
                'items' => array_values($this->cart),
                'payments' => [
                    [
                        'method' => $this->paymentMethod,
                        'amount_rp' => $this->cartTotal,
                    ],
                ],
                'discount_rp' => 0,
                'tax_rp' => 0,
            ]);

            Notification::make()
                ->success()
                ->title('Sale Completed')
                ->body("Invoice: {$sale->invoice_no}")
                ->send();

            // Clear cart
            $this->cart = [];
            $this->amountPaid = 0;

            // Optionally redirect to receipt
            // return redirect()->route('filament.admin.resources.sales.view', $sale);

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Checkout Failed')
                ->body($e->getMessage())
                ->send();
        }
    }

    public function clearCart(): void
    {
        $this->cart = [];
    }
}
```

### 4. POS View (Blade Template)

**File**: `resources/views/filament/pages/p-o-s.blade.php`

```blade
<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Left: Product Search & Cart --}}
        <div class="lg:col-span-2 space-y-4">
            {{-- Search Bar --}}
            <div class="bg-white rounded-lg shadow p-4">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    wire:keydown.enter="searchProduct"
                    placeholder="Scan barcode or search product..."
                    class="w-full px-4 py-3 text-lg border rounded-lg"
                    autofocus
                />
            </div>

            {{-- Cart Items --}}
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">Cart Items</h3>

                @if(empty($cart))
                    <div class="text-center text-gray-500 py-8">
                        <p>Cart is empty. Scan or search for products.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($cart as $key => $item)
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                                <div class="flex-1">
                                    <p class="font-medium">{{ $item['product_name'] }}</p>
                                    <p class="text-sm text-gray-600">
                                        Rp {{ number_format($item['price_per_unit_rp'], 0, ',', '.') }}
                                        / {{ $item['unit_type'] === 'WEIGHT' ? 'gram' : 'item' }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <input
                                        type="number"
                                        wire:model.live="cart.{{ $key }}.qty_units"
                                        wire:change="updateQuantity('{{ $key }}', $event.target.value)"
                                        class="w-20 px-2 py-1 border rounded"
                                        min="1"
                                    />
                                    <span class="font-semibold w-32 text-right">
                                        Rp {{ number_format($item['subtotal_rp'], 0, ',', '.') }}
                                    </span>
                                    <button
                                        wire:click="removeFromCart('{{ $key }}')"
                                        class="text-red-600 hover:text-red-800"
                                    >
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Right: Checkout Panel --}}
        <div class="space-y-4">
            {{-- Shift Info --}}
            @if($selectedShift)
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <p class="text-sm text-green-800">
                        <strong>Shift:</strong> #{{ $selectedShift->id }}<br>
                        <strong>Register:</strong> {{ $selectedShift->register->name }}
                    </p>
                </div>
            @endif

            {{-- Total & Payment --}}
            <div class="bg-white rounded-lg shadow p-4 space-y-4">
                <div class="border-b pb-4">
                    <div class="flex justify-between text-2xl font-bold">
                        <span>Total:</span>
                        <span>Rp {{ number_format($this->cartTotal, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Payment Method</label>
                    <select wire:model="paymentMethod" class="w-full border rounded-lg px-3 py-2">
                        <option value="CASH">Cash</option>
                        <option value="QRIS">QRIS</option>
                        <option value="TRANSFER">Transfer</option>
                        <option value="CARD">Card</option>
                        <option value="OTHER">Other</option>
                    </select>
                </div>

                <button
                    wire:click="checkout"
                    @if(empty($cart) || !$selectedShift) disabled @endif
                    class="w-full bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 text-white font-bold py-4 rounded-lg text-lg transition"
                >
                    Complete Sale
                </button>

                <button
                    wire:click="clearCart"
                    class="w-full bg-red-600 hover:bg-red-700 text-white font-semibold py-2 rounded-lg transition"
                >
                    Clear Cart
                </button>
            </div>
        </div>
    </div>
</x-filament-panels::page>
```

## Service Provider Registration

**File**: `app/Providers/AppServiceProvider.php`

```php
public function register(): void
{
    $this->app->singleton(InvoiceGenerator::class);
    $this->app->bind(CheckoutService::class);
}
```

## Checklist

- [ ] Invoice generator service created
- [ ] Checkout service created with transaction handling
- [ ] Stock locking implemented
- [ ] POS page created
- [ ] POS view designed
- [ ] Cart functionality working
- [ ] Product search working
- [ ] Checkout processing successfully
- [ ] Stock reduction working
- [ ] Stock movements created
- [ ] Void functionality implemented
- [ ] Services registered in container

---

**Next Phase**: Reports and Exports (see `07-reports-and-exports.md`)
