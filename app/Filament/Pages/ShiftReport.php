<?php

namespace App\Filament\Pages;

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

class ShiftReport extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithHeaderActions;
    use InteractsWithTable;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationLabel = 'Shift Report';

    protected static UnitEnum|string|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.shift-report';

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
            Select::make('status')
                ->label('Status')
                ->options([
                    'OPEN' => 'Open',
                    'CLOSED' => 'Closed',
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
                TextColumn::make('id')
                    ->label('Shift #')
                    ->sortable(),
                TextColumn::make('opened_at')
                    ->label('Opened')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                TextColumn::make('closed_at')
                    ->label('Closed')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->placeholder('Still Open'),
                TextColumn::make('store.name')
                    ->label('Store')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('register.name')
                    ->label('Register')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('cashier.name')
                    ->label('Cashier')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('opening_cash_rp')
                    ->label('Opening Cash')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('closing_cash_rp')
                    ->label('Closing Cash')
                    ->money('IDR')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('expected_cash_rp')
                    ->label('Expected Cash')
                    ->money('IDR')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('difference_rp')
                    ->label('Variance')
                    ->money('IDR')
                    ->sortable()
                    ->color(fn (?int $state): string => match (true) {
                        $state === null => 'gray',
                        $state > 0 => 'success',
                        $state < 0 => 'danger',
                        default => 'gray',
                    })
                    ->placeholder('-'),
                TextColumn::make('sales_count')
                    ->counts('sales')
                    ->label('Sales')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'OPEN' => 'success',
                        'CLOSED' => 'gray',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('opened_at', 'desc')
            ->actions([
                Action::make('viewDetails')
                    ->label('Details')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (Shift $record) => "Shift #{$record->id} Details")
                    ->modalContent(fn (Shift $record) => view('filament.pages.shift-details', ['shift' => $record]))
                    ->modalWidth('5xl'),
            ]);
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

        return Shift::query()
            ->with(['store', 'register', 'cashier', 'sales'])
            ->when($filters['date_from'] ?? null, fn (Builder $q, $v) => $q->whereDate('opened_at', '>=', $v)
            )
            ->when($filters['date_to'] ?? null, fn (Builder $q, $v) => $q->whereDate('opened_at', '<=', $v)
            )
            ->when($filters['store_id'] ?? null, fn (Builder $q, $v) => $q->where('store_id', $v)
            )
            ->when($filters['cashier_id'] ?? null, fn (Builder $q, $v) => $q->where('cashier_id', $v)
            )
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v)
            );
    }

    public function exportToPdf()
    {
        $pdfService = new \App\Services\ShiftPdfService($this->data ?? []);

        return $pdfService->generate();
    }

    public function exportToExcel()
    {
        $filename = 'shift-report-'.now()->format('Y-m-d-His').'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Services\ShiftExport($this->data ?? []),
            $filename
        );
    }

    public function getHeading(): string
    {
        return 'Shift Report';
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\ShiftReportStats::class,
        ];
    }
}
