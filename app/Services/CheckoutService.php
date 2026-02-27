<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\StoreProduct;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(
        protected InvoiceGenerator $invoiceGenerator
    ) {}

    /**
     * Process checkout
     *
     * @param  array  $data  Checkout data
     *
     * @throws Exception
     */
    public function process(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            // 1. Validate shift is open
            $shift = Shift::findOrFail($data['shift_id']);
            if ($shift->status !== 'OPEN') {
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

            if (! $inventory) {
                throw new Exception('Inventory not found for product.');
            }

            if ($inventory->stock_units < $item['qty_units']) {
                $storeProduct = StoreProduct::with('product')->find($item['store_product_id']);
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
        $inventory->decrement('stock_units', $itemData['qty_units']);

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

                $inventory->increment('stock_units', $item->qty_units);

                // Create stock movement audit
                StockMovement::create([
                    'store_id' => $sale->store_id,
                    'store_product_id' => $item->store_product_id,
                    'qty_units' => $item->qty_units, // Positive for return
                    'type' => 'RETURN',
                    'ref_table' => 'sales',
                    'ref_id' => $sale->id,
                    'created_by' => Auth::id(),
                    'note' => "Void sale #{$sale->invoice_no}: {$reason}",
                ]);
            }

            // Update sale status
            $sale->update(['status' => 'VOID']);

            return $sale;
        });
    }
}
