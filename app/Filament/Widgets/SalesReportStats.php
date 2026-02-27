<?php

namespace App\Filament\Widgets;

use App\Models\Sale;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class SalesReportStats extends BaseWidget
{
    public ?array $filters = [];

    #[On('updateFilters')]
    public function updateFilters(array $filters): void
    {
        $this->filters = $filters;
    }

    protected function getStats(): array
    {
        $query = Sale::query();

        // Apply filters from parent page
        if ($page = $this->getPage()) {
            $pageFilters = $page->data ?? [];

            $query->when($pageFilters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v)
            )
                ->when($pageFilters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v)
                )
                ->when($pageFilters['store_id'] ?? null, fn ($q, $v) => $q->where('store_id', $v)
                )
                ->when($pageFilters['cashier_id'] ?? null, fn ($q, $v) => $q->where('cashier_id', $v)
                )
                ->when($pageFilters['shift_id'] ?? null, fn ($q, $v) => $q->where('shift_id', $v)
                )
                ->when($pageFilters['status'] ?? null, fn ($q, $v) => $q->where('status', $v)
                );
        }

        $completedQuery = (clone $query)->where('status', 'COMPLETED');
        $voidQuery = (clone $query)->where('status', 'VOID');

        $totalSales = $completedQuery->count();
        $totalRevenue = $completedQuery->sum('total_rp');
        $totalDiscount = $completedQuery->sum('discount_rp');
        $voidedSales = $voidQuery->count();

        return [
            Stat::make('Total Sales', number_format($totalSales))
                ->description('Completed transactions')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('success'),

            Stat::make('Total Revenue', 'Rp '.number_format($totalRevenue, 0, ',', '.'))
                ->description('Gross sales amount')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Total Discount', 'Rp '.number_format($totalDiscount, 0, ',', '.'))
                ->description('Applied discounts')
                ->descriptionIcon('heroicon-m-tag')
                ->color('warning'),

            Stat::make('Voided Sales', number_format($voidedSales))
                ->description('Cancelled transactions')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),
        ];
    }

    protected function getPage()
    {
        return \Livewire\Livewire::current();
    }
}
