<div class="space-y-6">
    {{-- Shift Information --}}
    <div class="grid grid-cols-2 gap-4">
        <div>
            <h3 class="text-lg font-semibold mb-4 dark:text-white">Shift Information</h3>
            <dl class="space-y-2">
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Shift ID:</dt>
                    <dd class="font-medium dark:text-white">#{{ $shift->id }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Store:</dt>
                    <dd class="font-medium dark:text-white">{{ $shift->store->name }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Register:</dt>
                    <dd class="font-medium dark:text-white">{{ $shift->register->name }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Cashier:</dt>
                    <dd class="font-medium dark:text-white">{{ $shift->cashier->name }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Opened At:</dt>
                    <dd class="font-medium dark:text-white">{{ $shift->opened_at->format('Y-m-d H:i:s') }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Closed At:</dt>
                    <dd class="font-medium dark:text-white">
                        {{ $shift->closed_at ? $shift->closed_at->format('Y-m-d H:i:s') : 'Still Open' }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Status:</dt>
                    <dd>
                        <span
                            class="px-2 py-1 rounded text-sm {{ $shift->status === 'OPEN' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                            {{ $shift->status }}
                        </span>
                    </dd>
                </div>
            </dl>
        </div>

        <div>
            <h3 class="text-lg font-semibold mb-4 dark:text-white">Cash Summary</h3>
            <dl class="space-y-2">
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Opening Cash:</dt>
                    <dd class="font-medium dark:text-white">Rp {{ number_format($shift->opening_cash_rp, 0, ',', '.') }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Closing Cash:</dt>
                    <dd class="font-medium dark:text-white">
                        {{ $shift->closing_cash_rp ? 'Rp ' . number_format($shift->closing_cash_rp, 0, ',', '.') : '-' }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600 dark:text-gray-400">Expected Cash:</dt>
                    <dd class="font-medium dark:text-white">
                        {{ $shift->expected_cash_rp ? 'Rp ' . number_format($shift->expected_cash_rp, 0, ',', '.') : '-' }}
                    </dd>
                </div>
                <div class="flex justify-between pt-2 border-t dark:border-gray-600">
                    <dt class="text-gray-600 dark:text-gray-400 font-semibold">Variance:</dt>
                    <dd
                        class="font-bold {{ $shift->difference_rp > 0 ? 'text-green-600 dark:text-green-400' : ($shift->difference_rp < 0 ? 'text-red-600 dark:text-red-400' : 'dark:text-white') }}">
                        {{ $shift->difference_rp ? 'Rp ' . number_format($shift->difference_rp, 0, ',', '.') : '-' }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- Sales Summary --}}
    <div>
        <h3 class="text-lg font-semibold mb-4 dark:text-white">Sales Summary</h3>
        <div class="grid grid-cols-4 gap-4">
            <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                <p class="text-sm text-gray-600 dark:text-gray-400">Total Sales</p>
                <p class="text-2xl font-bold dark:text-white">{{ $shift->sales->count() }}</p>
            </div>
            <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg">
                <p class="text-sm text-gray-600 dark:text-gray-400">Total Revenue</p>
                <p class="text-2xl font-bold text-green-600 dark:text-green-400">
                    Rp {{ number_format($shift->sales->where('status', 'COMPLETED')->sum('total_rp'), 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-yellow-50 dark:bg-yellow-900/20 p-4 rounded-lg">
                <p class="text-sm text-gray-600 dark:text-gray-400">Voided Sales</p>
                <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">
                    {{ $shift->sales->where('status', 'VOID')->count() }}
                </p>
            </div>
            <div class="bg-purple-50 dark:bg-purple-900/20 p-4 rounded-lg">
                <p class="text-sm text-gray-600 dark:text-gray-400">Items Sold</p>
                <p class="text-2xl font-bold text-purple-600 dark:text-purple-400">
                    {{ $shift->sales->where('status', 'COMPLETED')->sum(fn($sale) => $sale->items->sum('qty_units')) }}
                </p>
            </div>
        </div>
    </div>

    {{-- Payment Methods Breakdown --}}
    @php
        $paymentBreakdown = $shift
            ->sales()
            ->where('status', 'COMPLETED')
            ->with('payments')
            ->get()
            ->flatMap(fn($sale) => $sale->payments)
            ->groupBy('method')
            ->map(fn($payments) => $payments->sum('amount_rp'));
    @endphp

    @if ($paymentBreakdown->isNotEmpty())
        <div>
            <h3 class="text-lg font-semibold mb-4 dark:text-white">Payment Methods</h3>
            <div class="grid grid-cols-3 gap-4">
                @foreach ($paymentBreakdown as $method => $amount)
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $method }}</p>
                        <p class="text-xl font-bold dark:text-white">Rp {{ number_format($amount, 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Cash Movements --}}
    @if ($shift->cashMovements->isNotEmpty())
        <div>
            <h3 class="text-lg font-semibold mb-4 dark:text-white">Cash Movements</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Time</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Type</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Amount</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Note</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($shift->cashMovements as $movement)
                            <tr>
                                <td class="px-4 py-3 text-sm dark:text-white">
                                    {{ $movement->created_at->format('H:i:s') }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span
                                        class="px-2 py-1 rounded text-xs {{ $movement->type === 'IN' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300' }}">
                                        {{ $movement->type }}
                                    </span>
                                </td>
                                <td
                                    class="px-4 py-3 text-sm font-medium {{ $movement->type === 'IN' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ $movement->type === 'IN' ? '+' : '-' }}Rp
                                    {{ number_format($movement->amount_rp, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-sm dark:text-gray-300">{{ $movement->note ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
