<?php

namespace App\Filament\Pages;

use App\Models\Shift;
use App\Models\StoreProduct;
use App\Services\CheckoutService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use UnitEnum;

class POS extends Page
{
    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'POS';

    protected static UnitEnum|string|null $navigationGroup = 'Transactions';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.p-o-s';

    protected static bool $shouldRegisterNavigation = true;

    public static function shouldRegisterNavigation(): bool
    {
        return static::$shouldRegisterNavigation;
    }

    public function getHeading(): string
    {
        return 'POS';
    }

    public function getSubheading(): ?string
    {
        return 'Scan barcode or search product';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getHeaderWidgets(): array
    {
        return [];
    }

    public function hasLogo(): bool
    {
        return false;
    }

    public array $cart = [];

    public string $search = '';

    public ?int $selectedShiftId = null;

    public string $paymentMethod = 'CASH';

    public int $amountPaid = 0;

    public function mount(): void
    {
        // Check if user has an open shift
        $shift = Shift::where('cashier_id', Auth::id())
            ->where('status', 'OPEN')
            ->latest()
            ->first();

        if ($shift) {
            $this->selectedShiftId = $shift->id;
        } else {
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
        if (empty($this->search)) {
            return;
        }

        $storeId = Auth::user()->store_id;

        if (! $storeId) {
            Notification::make()
                ->danger()
                ->title('No Store Assigned')
                ->body('Your account is not assigned to a store.')
                ->send();

            return;
        }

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
            $this->addToCart($products->first()->id);
        } elseif ($products->count() > 1) {
            Notification::make()
                ->info()
                ->title('Multiple Products Found')
                ->body('Please be more specific in your search.')
                ->send();
        } else {
            Notification::make()
                ->warning()
                ->title('Product Not Found')
                ->body('No products match your search.')
                ->send();
        }
    }

    public function addToCart(int $storeProductId): void
    {
        $storeProduct = StoreProduct::with('product', 'inventory')->find($storeProductId);

        if (! $storeProduct) {
            return;
        }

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

    public function updateQuantity(int $key, int $qty): void
    {
        if ($qty <= 0) {
            unset($this->cart[$key]);
        } else {
            $this->cart[$key]['qty_units'] = $qty;
            $this->updateCartTotal($key);
        }
    }

    protected function updateCartTotal(int $key): void
    {
        $this->cart[$key]['subtotal_rp'] =
            $this->cart[$key]['qty_units'] * $this->cart[$key]['price_per_unit_rp'];
    }

    public function removeFromCart(int $key): void
    {
        unset($this->cart[$key]);
    }

    #[Computed]
    public function cartTotal(): int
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

        if (! $this->selectedShiftId) {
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
                'shift_id' => $this->selectedShiftId,
                'items' => array_values($this->cart),
                'payments' => [
                    [
                        'method' => $this->paymentMethod,
                        'amount_rp' => $this->cartTotal(),
                    ],
                ],
                'discount_rp' => 0,
                'tax_rp' => 0,
            ]);

            Notification::make()
                ->success()
                ->title('Sale Completed')
                ->body("Invoice: {$sale->invoice_no} - Total: Rp ".number_format($sale->total_rp, 0, ',', '.'))
                ->send();

            // Clear cart
            $this->cart = [];
            $this->amountPaid = 0;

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

        Notification::make()
            ->info()
            ->title('Cart Cleared')
            ->send();
    }
}
