<?php

namespace App\Filament\Widgets;

use App\Models\Shift;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ShiftReportStats extends BaseWidget
{
    protected function getStats(): array
    {
        $query = Shift::query();

        // Apply filters from parent page
        if ($page = $this->getPage()) {
            $pageFilters = $page->data ?? [];

            $query->when($pageFilters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('opened_at', '>=', $v)
            )
                ->when($pageFilters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('opened_at', '<=', $v)
                )
                ->when($pageFilters['store_id'] ?? null, fn ($q, $v) => $q->where('store_id', $v)
                )
                ->when($pageFilters['cashier_id'] ?? null, fn ($q, $v) => $q->where('cashier_id', $v)
                )
                ->when($pageFilters['status'] ?? null, fn ($q, $v) => $q->where('status', $v)
                );
        }

        $totalShifts = $query->count();
        $openShifts = (clone $query)->where('status', 'OPEN')->count();
        $closedShifts = (clone $query)->where('status', 'CLOSED')->count();

        $totalVariance = (clone $query)
            ->where('status', 'CLOSED')
            ->sum('difference_rp');

        return [
            Stat::make('Total Shifts', number_format($totalShifts))
                ->description('All shifts in period')
                ->descriptionIcon('heroicon-m-clock')
                ->color('info'),

            Stat::make('Open Shifts', number_format($openShifts))
                ->description('Currently active')
                ->descriptionIcon('heroicon-m-lock-open')
                ->color('success'),

            Stat::make('Closed Shifts', number_format($closedShifts))
                ->description('Completed shifts')
                ->descriptionIcon('heroicon-m-lock-closed')
                ->color('gray'),

            Stat::make('Total Variance', 'Rp '.number_format(abs($totalVariance), 0, ',', '.'))
                ->description($totalVariance >= 0 ? 'Overage' : 'Shortage')
                ->descriptionIcon($totalVariance >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($totalVariance >= 0 ? 'success' : 'danger'),
        ];
    }

    protected function getPage()
    {
        return \Livewire\Livewire::current();
    }
}
