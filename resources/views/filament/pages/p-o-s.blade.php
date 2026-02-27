<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="space-y-6 xl:col-span-8">
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span>Scan or Search</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">Press Enter to add</span>
                        </div>
                    </x-slot>

                    <div class="flex flex-col gap-3 sm:flex-row">
                        <x-filament::input.wrapper class="flex-1">
                            <x-filament::input type="text" wire:model="search" wire:keydown.enter="searchProduct"
                                placeholder="Scan barcode or type product name, SKU..." autofocus
                                class="h-12 text-base" />
                        </x-filament::input.wrapper>

                        <x-filament::button wire:click="searchProduct" color="primary" size="lg" class="h-12">
                            Search
                        </x-filament::button>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div
                            class="rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Items</p>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ count($cart) }}
                            </p>
                        </div>
                        <div
                            class="rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Total</p>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white">
                                Rp {{ number_format($this->cartTotal, 0, ',', '.') }}
                            </p>
                        </div>
                        <div
                            class="rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Shift</p>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ $selectedShiftId ? 'Open' : 'Closed' }}
                            </p>
                        </div>
                        <div
                            class="rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Payment</p>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ $paymentMethod }}
                            </p>
                        </div>
                    </div>
                </x-filament::section>

                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex w-full items-center justify-between">
                            <span>Cart</span>
                            @if (!empty($cart))
                                <x-filament::badge>
                                    {{ count($cart) }} {{ Str::plural('item', count($cart)) }}
                                </x-filament::badge>
                            @endif
                        </div>
                    </x-slot>

                    @if (empty($cart))
                        <div
                            class="flex flex-col items-center justify-center rounded-lg bg-gray-50 py-12 text-center dark:bg-gray-800/40">
                            <div class="rounded-full bg-white p-6 shadow-sm dark:bg-gray-900">
                                <x-filament::icon icon="heroicon-o-shopping-cart" class="h-12 w-12 text-gray-400" />
                            </div>
                            <div class="mt-4">
                                <p class="font-semibold text-gray-900 dark:text-white">Cart is empty</p>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Start scanning or searching
                                    products</p>
                            </div>
                        </div>
                    @else
                        <div
                            class="hidden grid-cols-12 gap-4 border-b border-gray-200 pb-3 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:text-gray-400 md:grid">
                            <div class="col-span-6">Item</div>
                            <div class="col-span-3">Qty</div>
                            <div class="col-span-2 text-right">Subtotal</div>
                            <div class="col-span-1 text-right">Remove</div>
                        </div>

                        <div class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($cart as $key => $item)
                                <div class="grid grid-cols-1 gap-4 py-4 md:grid-cols-12 md:items-center">
                                    <div class="md:col-span-6">
                                        <p class="truncate font-medium text-gray-900 dark:text-white">
                                            {{ $item['product_name'] }}
                                        </p>
                                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                            Rp {{ number_format($item['price_per_unit_rp'], 0, ',', '.') }}
                                            <span class="mx-1">•</span>
                                            {{ $item['unit_type'] === 'WEIGHT' ? 'per gram' : 'per item' }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2 md:col-span-3">
                                        <x-filament::icon-button icon="heroicon-m-minus" size="sm"
                                            wire:click="updateQuantity({{ $key }}, {{ $item['qty_units'] - 1 }})" />

                                        <div class="w-24">
                                            <x-filament::input type="number"
                                                wire:model.live="cart.{{ $key }}.qty_units"
                                                wire:change="updateQuantity({{ $key }}, $event.target.value)"
                                                min="1" class="text-center" />
                                        </div>

                                        <x-filament::icon-button icon="heroicon-m-plus" size="sm"
                                            wire:click="updateQuantity({{ $key }}, {{ $item['qty_units'] + 1 }})" />
                                    </div>

                                    <div class="text-right md:col-span-2">
                                        <p class="font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($item['subtotal_rp'], 0, ',', '.') }}
                                        </p>
                                    </div>

                                    <div class="flex justify-end md:col-span-1">
                                        <x-filament::icon-button icon="heroicon-m-trash" color="danger" tooltip="Remove"
                                            wire:click="removeFromCart({{ $key }})" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            </div>

            <div class="space-y-6 xl:col-span-4 xl:sticky xl:top-6 self-start">
                @if ($selectedShiftId)
                    <x-filament::section>
                        <div class="flex items-center gap-4 rounded-lg bg-success-50 p-4 dark:bg-success-500/10">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-success-500">
                                <x-filament::icon icon="heroicon-s-check-circle" class="h-6 w-6 text-white" />
                            </div>
                            <div class="flex-1">
                                <p class="font-semibold text-success-700 dark:text-success-300">Shift Active</p>
                                <p class="text-sm text-success-600 dark:text-success-400">Shift ID:
                                    #{{ $selectedShiftId }}</p>
                            </div>
                        </div>
                    </x-filament::section>
                @else
                    <x-filament::section>
                        <div class="flex items-center gap-4 rounded-lg bg-warning-50 p-4 dark:bg-warning-500/10">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-warning-500">
                                <x-filament::icon icon="heroicon-s-exclamation-triangle" class="h-6 w-6 text-white" />
                            </div>
                            <div class="flex-1">
                                <p class="font-semibold text-warning-700 dark:text-warning-300">No Open Shift</p>
                                <p class="text-sm text-warning-600 dark:text-warning-400">Please open a shift before
                                    using POS.</p>
                            </div>
                        </div>
                    </x-filament::section>
                @endif

                <x-filament::section>
                    <x-slot name="heading">Payment</x-slot>

                    <div class="space-y-4">
                        <div
                            class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/50">
                            <div class="flex items-baseline justify-between">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Subtotal</span>
                                <span class="text-lg font-semibold text-gray-900 dark:text-white">
                                    Rp {{ number_format($this->cartTotal, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="mt-3 border-t border-gray-200 pt-3 dark:border-gray-700">
                                <div class="flex items-baseline justify-between">
                                    <span class="font-bold text-gray-900 dark:text-white">Total</span>
                                    <span class="text-3xl font-bold text-primary-600 dark:text-primary-400">
                                        Rp {{ number_format($this->cartTotal, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <x-filament::input.wrapper>
                                <x-filament::input.select wire:model="paymentMethod">
                                    <option value="CASH">💵 Cash</option>
                                    <option value="QRIS">📱 QRIS</option>
                                    <option value="TRANSFER">🏦 Bank Transfer</option>
                                    <option value="CARD">💳 Card</option>
                                    <option value="OTHER">Other</option>
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </div>

                        <div class="space-y-2">
                            <x-filament::button wire:click="checkout" color="success" size="xl"
                                :disabled="empty($cart) || !$selectedShiftId" class="w-full">
                                Complete Sale
                            </x-filament::button>

                            <x-filament::button wire:click="clearCart" color="danger" outlined :disabled="empty($cart)"
                                class="w-full">
                                Clear Cart
                            </x-filament::button>
                        </div>
                    </div>
                </x-filament::section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
