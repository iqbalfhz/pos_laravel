<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SalesPdfService
{
    public function __construct(
        protected array $filters
    ) {}

    public function generate()
    {
        $sales = $this->getSalesData();
        $stats = $this->getStats($sales);

        $filename = 'sales-report-'.now()->format('Y-m-d-His').'.pdf';
        $tempPath = storage_path('app/temp/'.$filename);

        // Ensure temp directory exists
        if (! file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        \Spatie\LaravelPdf\Facades\Pdf::view('exports.sales-pdf', [
            'sales' => $sales,
            'stats' => $stats,
            'filters' => $this->filters,
        ])
            ->format('a4')
            ->save($tempPath);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    protected function getSalesData(): Collection
    {
        return Sale::query()
            ->with(['store', 'cashier', 'items'])
            ->when($this->filters['date_from'] ?? null, fn (Builder $q, $v) => $q->whereDate('created_at', '>=', $v)
            )
            ->when($this->filters['date_to'] ?? null, fn (Builder $q, $v) => $q->whereDate('created_at', '<=', $v)
            )
            ->when($this->filters['store_id'] ?? null, fn (Builder $q, $v) => $q->where('store_id', $v)
            )
            ->when($this->filters['cashier_id'] ?? null, fn (Builder $q, $v) => $q->where('cashier_id', $v)
            )
            ->when($this->filters['shift_id'] ?? null, fn (Builder $q, $v) => $q->where('shift_id', $v)
            )
            ->when($this->filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v)
            )
            ->orderBy('created_at', 'desc')
            ->get();
    }

    protected function getStats(Collection $sales): array
    {
        $completed = $sales->where('status', 'COMPLETED');
        $voided = $sales->where('status', 'VOID');

        return [
            'total_sales' => $completed->count(),
            'total_revenue' => $completed->sum('total_rp'),
            'total_discount' => $completed->sum('discount_rp'),
            'voided_sales' => $voided->count(),
        ];
    }
}
