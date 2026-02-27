<?php

namespace App\Services;

use App\Models\Shift;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ShiftPdfService
{
    public function __construct(
        protected array $filters
    ) {}

    public function generate()
    {
        $shifts = $this->getShiftsData();
        $stats = $this->getStats($shifts);

        $filename = 'shift-report-'.now()->format('Y-m-d-His').'.pdf';
        $tempPath = storage_path('app/temp/'.$filename);

        // Ensure temp directory exists
        if (! file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        \Spatie\LaravelPdf\Facades\Pdf::view('exports.shift-pdf', [
            'shifts' => $shifts,
            'stats' => $stats,
            'filters' => $this->filters,
        ])
            ->format('a4')
            ->orientation('landscape')
            ->save($tempPath);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    protected function getShiftsData(): Collection
    {
        return Shift::query()
            ->with(['store', 'register', 'cashier', 'sales'])
            ->when($this->filters['date_from'] ?? null, fn (Builder $q, $v) => $q->whereDate('opened_at', '>=', $v)
            )
            ->when($this->filters['date_to'] ?? null, fn (Builder $q, $v) => $q->whereDate('opened_at', '<=', $v)
            )
            ->when($this->filters['store_id'] ?? null, fn (Builder $q, $v) => $q->where('store_id', $v)
            )
            ->when($this->filters['cashier_id'] ?? null, fn (Builder $q, $v) => $q->where('cashier_id', $v)
            )
            ->when($this->filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v)
            )
            ->orderBy('opened_at', 'desc')
            ->get();
    }

    protected function getStats(Collection $shifts): array
    {
        $closed = $shifts->where('status', 'CLOSED');
        $open = $shifts->where('status', 'OPEN');

        return [
            'total_shifts' => $shifts->count(),
            'open_shifts' => $open->count(),
            'closed_shifts' => $closed->count(),
            'total_variance' => $closed->sum('difference_rp'),
        ];
    }
}
