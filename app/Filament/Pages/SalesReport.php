<?php

namespace App\Filament\Pages;

use App\Models\Sale;
use App\Models\Shift;
use App\Models\Store;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Concerns\InteractsWithHeaderActions;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SalesReport extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithHeaderActions;
    use InteractsWithTable;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Sales Report';

    protected static UnitEnum|string|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.sales-report';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user->can('view_reports')
            || $user->can('view_own_store_reports')
            || $user->can('view_all_stores_reports');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::canAccess();
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'date_from' => now()->startOfMonth()->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d'),
            'store_id' => Auth::user()->store_id,
        ]);
    }

    protected function getFormSchema(): array
    {
        return [
            DatePicker::make('date_from')
                ->label('From Date')
                ->required()
                ->default(now()->startOfMonth())
                ->columnSpan(1),
            DatePicker::make('date_to')
                ->label('To Date')
                ->required()
                ->default(now())
                ->columnSpan(1),
            Select::make('store_id')
                ->label('Store')
                ->options(Store::pluck('name', 'id'))
                ->searchable()
                ->placeholder('All Stores')
                ->columnSpan(1),
            Select::make('cashier_id')
                ->label('Cashier')
                ->options(User::role('cashier')->pluck('name', 'id'))
                ->searchable()
                ->placeholder('All Cashiers')
                ->columnSpan(1),
            Select::make('shift_id')
                ->label('Shift')
                ->options(function () {
                    $state = $this->data ?? [];

                    return Shift::query()
                        ->when($state['store_id'] ?? null, fn ($q, $v) => $q->where('store_id', $v))
                        ->when($state['cashier_id'] ?? null, fn ($q, $v) => $q->where('cashier_id', $v))
                        ->latest()
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn ($shift) => [
                            $shift->id => "#{$shift->id} - ".$shift->opened_at->format('Y-m-d H:i'),
                        ]);
                })
                ->searchable()
                ->placeholder('All Shifts')
                ->columnSpan(1),
            Select::make('status')
                ->label('Status')
                ->options([
                    'COMPLETED' => 'Completed',
                    'VOID' => 'Void',
                ])
                ->placeholder('All Status')
                ->columnSpan(1),
        ];
    }

    protected function getFormStatePath(): string
    {
        return 'data';
    }

    protected function getFormColumns(): int
    {
        return 3;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('invoice_no')
                    ->label('Invoice')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Invoice copied!')
                    ->copyMessageDuration(1500),
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                TextColumn::make('store.name')
                    ->label('Store')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('cashier.name')
                    ->label('Cashier')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('shift_id')
                    ->label('Shift')
                    ->sortable(),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items')
                    ->sortable(),
                TextColumn::make('subtotal_rp')
                    ->label('Subtotal')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('discount_rp')
                    ->label('Discount')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('tax_rp')
                    ->label('Tax')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('total_rp')
                    ->label('Total')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold')
                    ->color('success'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'COMPLETED' => 'success',
                        'VOID' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Export PDF')
                ->color('danger')
                ->icon('heroicon-o-document-arrow-down')
                ->action(fn () => $this->exportToPdf()),
            Action::make('exportExcel')
                ->label('Export Excel')
                ->color('success')
                ->icon('heroicon-o-table-cells')
                ->action(fn () => $this->exportToExcel()),
        ];
    }

    protected function getTableQuery(): Builder
    {
        $filters = $this->data ?? [];

        return Sale::query()
            ->with(['store', 'cashier', 'items'])
            ->when($filters['date_from'] ?? null, fn (Builder $q, $v) => $q->whereDate('created_at', '>=', $v)
            )
            ->when($filters['date_to'] ?? null, fn (Builder $q, $v) => $q->whereDate('created_at', '<=', $v)
            )
            ->when($filters['store_id'] ?? null, fn (Builder $q, $v) => $q->where('store_id', $v)
            )
            ->when($filters['cashier_id'] ?? null, fn (Builder $q, $v) => $q->where('cashier_id', $v)
            )
            ->when($filters['shift_id'] ?? null, fn (Builder $q, $v) => $q->where('shift_id', $v)
            )
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v)
            );
    }

    public function exportToPdf()
    {
        $pdfService = new \App\Services\SalesPdfService($this->data ?? []);

        return $pdfService->generate();
    }

    public function exportToExcel()
    {
        $filename = 'sales-report-'.now()->format('Y-m-d-His').'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Services\SalesExport($this->data ?? []),
            $filename
        );
    }

    public function getHeading(): string
    {
        return 'Sales Report';
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\SalesReportStats::class,
        ];
    }
}
