# Phase 7: Reports and Exports

## Overview

Implement comprehensive reporting system with:

1. Sales reports (daily, period, cashier, store)
2. Shift reports
3. Inventory reports
4. Export to Excel and PDF
5. Store-specific and consolidated reports

## Report Types

### 1. Sales Report

- Filter by: Date range, store, cashier, shift, status
- Metrics: Total sales, number of transactions, average ticket, payment methods
- Export: PDF, Excel

### 2. Shift Report

- Filter by: Date range, store, cashier
- Metrics: Opening/closing cash, sales during shift, cash movements, variance
- Export: PDF, Excel

### 3. Inventory Report

- Filter by: Store, product type
- Metrics: Current stock, stock value, low stock alerts
- Export: Excel

### 4. Stock Movement Report

- Filter by: Date range, store, product, movement type
- Metrics: All stock changes with audit trail
- Export: Excel

## Implementation

### 1. Sales Report Page

**Generate:**

```bash
php artisan make:filament-page SalesReport
```

**File**: `app/Filament/Pages/SalesReport.php`

```php
<?php

namespace App\Filament\Pages;

use App\Models\Sale;
use App\Models\Store;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\Action;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\SalesReportExport;

class SalesReport extends Page implements HasForms, HasTable
{
    use InteractsWithForms, InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';
    protected static ?string $navigationGroup = 'Reports';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.sales-report';

    public $dateFrom;
    public $dateTo;
    public $storeId = null;
    public $status = null;

    public function mount(): void
    {
        // Default to today
        $this->dateFrom = now()->startOfDay()->toDateString();
        $this->dateTo = now()->endOfDay()->toDateString();

        // Set store if user is store-specific
        if (auth()->user()->store_id) {
            $this->storeId = auth()->user()->store_id;
        }
    }

    protected function getFormSchema(): array
    {
        return [
            DatePicker::make('dateFrom')
                ->label('From')
                ->default(now()->startOfDay()),
            DatePicker::make('dateTo')
                ->label('To')
                ->default(now()->endOfDay()),
            Select::make('storeId')
                ->label('Store')
                ->options(Store::pluck('name', 'id'))
                ->placeholder('All Stores')
                ->visible(fn() => auth()->user()->store_id === null),
            Select::make('status')
                ->options([
                    'COMPLETED' => 'Completed',
                    'VOID' => 'Void',
                    'REFUNDED' => 'Refunded',
                ])
                ->placeholder('All Status'),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('invoice_no')
                    ->label('Invoice')
                    ->searchable(),
                TextColumn::make('store.name')
                    ->visible(fn() => auth()->user()->store_id === null),
                TextColumn::make('cashier.name')
                    ->label('Cashier'),
                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'success' => 'COMPLETED',
                        'danger' => 'VOID',
                        'warning' => 'REFUNDED',
                    ]),
                TextColumn::make('total_rp')
                    ->label('Total')
                    ->money('IDR')
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->money('IDR')
                            ->label('Total Sales'),
                    ]),
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime()
                    ->sortable(),
            ])
            ->headerActions([
                Action::make('exportExcel')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action('exportToExcel'),
                Action::make('exportPDF')
                    ->label('Export PDF')
                    ->icon('heroicon-o-document')
                    ->action('exportToPDF'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected function getTableQuery(): Builder
    {
        $query = Sale::with(['store', 'cashier'])
            ->whereBetween('created_at', [
                $this->dateFrom ?? now()->startOfDay(),
                $this->dateTo ?? now()->endOfDay(),
            ]);

        if ($this->storeId) {
            $query->where('store_id', $this->storeId);
        } elseif (auth()->user()->store_id) {
            $query->where('store_id', auth()->user()->store_id);
        }

        if ($this->status) {
            $query->where('status', $this->status);
        }

        return $query;
    }

    public function exportToExcel()
    {
        $sales = $this->getTableQuery()->get();

        return Excel::download(
            new SalesReportExport($sales, $this->dateFrom, $this->dateTo),
            'sales-report-' . now()->format('Y-m-d-His') . '.xlsx'
        );
    }

    public function exportToPDF()
    {
        $sales = $this->getTableQuery()->get();

        $pdf = \Spatie\LaravelPdf\Facades\Pdf::view('reports.sales', [
            'sales' => $sales,
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'store' => $this->storeId ? Store::find($this->storeId) : null,
        ]);

        return response()->streamDownload(
            fn() => print($pdf->string()),
            'sales-report-' . now()->format('Y-m-d-His') . '.pdf'
        );
    }

    protected function getHeaderWidgets(): array
    {
        return [
            // Add stats widgets here
        ];
    }
}
```

### 2. Sales Report View

**File**: `resources/views/filament/pages/sales-report.blade.php`

```blade
<x-filament-panels::page>
    <div class="space-y-4">
        {{-- Filters --}}
        <x-filament::section>
            <x-slot name="heading">
                Filters
            </x-slot>

            <form wire:submit.prevent="$refresh" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                {{ $this->form }}

                <div class="flex items-end">
                    <x-filament::button type="submit" class="w-full">
                        Apply Filters
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Summary Stats --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            @php
                $sales = $this->getTableQuery()->where('status', 'COMPLETED')->get();
                $totalSales = $sales->sum('total_rp');
                $totalTransactions = $sales->count();
                $avgTicket = $totalTransactions > 0 ? $totalSales / $totalTransactions : 0;
            @endphp

            <x-filament::section>
                <div class="text-center">
                    <p class="text-sm text-gray-600">Total Sales</p>
                    <p class="text-2xl font-bold">Rp {{ number_format($totalSales, 0, ',', '.') }}</p>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <p class="text-sm text-gray-600">Transactions</p>
                    <p class="text-2xl font-bold">{{ number_format($totalTransactions) }}</p>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <p class="text-sm text-gray-600">Avg Ticket</p>
                    <p class="text-2xl font-bold">Rp {{ number_format($avgTicket, 0, ',', '.') }}</p>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <p class="text-sm text-gray-600">Void/Refund</p>
                    <p class="text-2xl font-bold">
                        {{ $this->getTableQuery()->whereIn('status', ['VOID', 'REFUNDED'])->count() }}
                    </p>
                </div>
            </x-filament::section>
        </div>

        {{-- Table --}}
        {{ $this->table }}
    </div>
</x-filament-panels::page>
```

### 3. Sales Report Export (Excel)

**File**: `app/Exports/SalesReportExport.php`

```php
<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesReportExport implements FromCollection, WithHeadings, WithMapping, WithTitle, WithStyles
{
    protected Collection $sales;
    protected string $dateFrom;
    protected string $dateTo;

    public function __construct(Collection $sales, string $dateFrom, string $dateTo)
    {
        $this->sales = $sales;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
    }

    public function collection(): Collection
    {
        return $this->sales;
    }

    public function headings(): array
    {
        return [
            'Invoice No',
            'Store',
            'Cashier',
            'Date',
            'Status',
            'Subtotal (Rp)',
            'Discount (Rp)',
            'Tax (Rp)',
            'Total (Rp)',
            'Payment Method',
        ];
    }

    public function map($sale): array
    {
        return [
            $sale->invoice_no,
            $sale->store->name,
            $sale->cashier->name,
            $sale->created_at->format('Y-m-d H:i:s'),
            $sale->status,
            $sale->subtotal_rp,
            $sale->discount_rp,
            $sale->tax_rp,
            $sale->total_rp,
            $sale->payments->pluck('method')->implode(', '),
        ];
    }

    public function title(): string
    {
        return 'Sales Report';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
```

### 4. Sales Report PDF View

**File**: `resources/views/reports/sales.blade.php`

```blade
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sales Report</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h2 { margin: 5px 0; }
        .info { margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .text-right { text-align: right; }
        .total-row { font-weight: bold; background-color: #f9f9f9; }
    </style>
</head>
<body>
    <div class="header">
        <h2>SALES REPORT</h2>
        <p>{{ $dateFrom }} - {{ $dateTo }}</p>
        @if($store)
            <p>Store: {{ $store->name }}</p>
        @else
            <p>All Stores</p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Store</th>
                <th>Cashier</th>
                <th>Date</th>
                <th>Status</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sales as $sale)
            <tr>
                <td>{{ $sale->invoice_no }}</td>
                <td>{{ $sale->store->name }}</td>
                <td>{{ $sale->cashier->name }}</td>
                <td>{{ $sale->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $sale->status }}</td>
                <td class="text-right">Rp {{ number_format($sale->total_rp, 0, ',', '.') }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="5" class="text-right">TOTAL:</td>
                <td class="text-right">Rp {{ number_format($sales->where('status', 'COMPLETED')->sum('total_rp'), 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 30px;">
        <p><strong>Summary:</strong></p>
        <ul>
            <li>Total Transactions: {{ $sales->count() }}</li>
            <li>Completed: {{ $sales->where('status', 'COMPLETED')->count() }}</li>
            <li>Void: {{ $sales->where('status', 'VOID')->count() }}</li>
            <li>Refunded: {{ $sales->where('status', 'REFUNDED')->count() }}</li>
        </ul>
    </div>

    <div style="margin-top: 30px; text-align: right; font-size: 10px;">
        <p>Generated: {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>
</body>
</html>
```

### 5. Shift Report Page

**File**: `app/Filament/Pages/ShiftReport.php`

```php
<?php

namespace App\Filament\Pages;

use App\Models\Shift;
use App\Models\Store;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;

class ShiftReport extends Page implements HasForms, HasTable
{
    use InteractsWithForms, InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationGroup = 'Reports';
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.shift-report';

    public $dateFrom;
    public $dateTo;
    public $storeId = null;

    public function mount(): void
    {
        $this->dateFrom = now()->startOfDay()->toDateString();
        $this->dateTo = now()->endOfDay()->toDateString();

        if (auth()->user()->store_id) {
            $this->storeId = auth()->user()->store_id;
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('id')
                    ->label('Shift #'),
                TextColumn::make('store.name')
                    ->visible(fn() => auth()->user()->store_id === null),
                TextColumn::make('register.name'),
                TextColumn::make('cashier.name'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('opening_cash_rp')
                    ->label('Opening')
                    ->money('IDR'),
                TextColumn::make('sales_sum_total_rp')
                    ->label('Sales')
                    ->sum('sales', 'total_rp')
                    ->money('IDR'),
                TextColumn::make('closing_cash_rp')
                    ->label('Closing')
                    ->money('IDR'),
                TextColumn::make('difference_rp')
                    ->label('Difference')
                    ->money('IDR')
                    ->color(fn($state) => $state == 0 ? 'success' : 'warning'),
                TextColumn::make('opened_at')
                    ->dateTime(),
                TextColumn::make('closed_at')
                    ->dateTime(),
            ])
            ->defaultSort('opened_at', 'desc');
    }

    protected function getTableQuery(): Builder
    {
        $query = Shift::with(['store', 'register', 'cashier', 'sales'])
            ->whereBetween('opened_at', [
                $this->dateFrom ?? now()->startOfDay(),
                $this->dateTo ?? now()->endOfDay(),
            ]);

        if ($this->storeId) {
            $query->where('store_id', $this->storeId);
        } elseif (auth()->user()->store_id) {
            $query->where('store_id', auth()->user()->store_id);
        }

        return $query;
    }
}
```

### 6. Inventory Report Page

**File**: `app/Filament/Pages/InventoryReport.php`

```php
<?php

namespace App\Filament\Pages;

use App\Models\StoreProduct;
use App\Models\Store;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\Action;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\InventoryReportExport;

class InventoryReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-cube-transparent';
    protected static ?string $navigationGroup = 'Reports';
    protected static ?int $navigationSort = 3;
    protected static string $view = 'filament.pages.inventory-report';

    public $storeId = null;

    public function mount(): void
    {
        if (auth()->user()->store_id) {
            $this->storeId = auth()->user()->store_id;
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('store.name')
                    ->visible(fn() => auth()->user()->store_id === null),
                TextColumn::make('product.name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.unit_type')
                    ->label('Type')
                    ->badge(),
                TextColumn::make('inventory.stock_units')
                    ->label('Stock')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('price_per_unit_rp')
                    ->label('Price/Unit')
                    ->money('IDR'),
                TextColumn::make('stock_value')
                    ->label('Stock Value')
                    ->state(function (StoreProduct $record) {
                        return $record->inventory
                            ? $record->inventory->stock_units * $record->price_per_unit_rp
                            : 0;
                    })
                    ->money('IDR'),
            ])
            ->headerActions([
                Action::make('exportExcel')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action('exportToExcel'),
            ]);
    }

    protected function getTableQuery(): Builder
    {
        $query = StoreProduct::with(['store', 'product', 'inventory'])
            ->where('is_active', true);

        if ($this->storeId) {
            $query->where('store_id', $this->storeId);
        } elseif (auth()->user()->store_id) {
            $query->where('store_id', auth()->user()->store_id);
        }

        return $query;
    }

    public function exportToExcel()
    {
        $inventory = $this->getTableQuery()->get();

        return Excel::download(
            new InventoryReportExport($inventory),
            'inventory-report-' . now()->format('Y-m-d-His') . '.xlsx'
        );
    }
}
```

### 7. Inventory Report Export

**File**: `app/Exports/InventoryReportExport.php`

```php
<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class InventoryReportExport implements FromCollection, WithHeadings, WithMapping
{
    protected Collection $inventory;

    public function __construct(Collection $inventory)
    {
        $this->inventory = $inventory;
    }

    public function collection(): Collection
    {
        return $this->inventory;
    }

    public function headings(): array
    {
        return [
            'Store',
            'Product',
            'Type',
            'Stock',
            'Price/Unit (Rp)',
            'Stock Value (Rp)',
        ];
    }

    public function map($item): array
    {
        return [
            $item->store->name,
            $item->product->name,
            $item->product->unit_type,
            $item->inventory->stock_units ?? 0,
            $item->price_per_unit_rp,
            ($item->inventory->stock_units ?? 0) * $item->price_per_unit_rp,
        ];
    }
}
```

## Checklist

- [ ] Sales report page created with filters
- [ ] Sales report stats widgets working
- [ ] Excel export for sales working
- [ ] PDF export for sales working
- [ ] Shift report page created
- [ ] Inventory report page created
- [ ] Inventory Excel export working
- [ ] Store-specific scoping applied
- [ ] Date range filters working
- [ ] Summary calculations accurate
- [ ] PDF templates styled properly
- [ ] All exports download successfully

---

**Next Phase**: Permissions and Scoping (see `08-permissions-and-scoping.md`)
