<?php

namespace App\Services;

use App\Models\Shift;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ShiftExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        protected array $filters
    ) {}

    public function query()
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
            ->orderBy('opened_at', 'desc');
    }

    public function headings(): array
    {
        return [
            'Shift ID',
            'Opened At',
            'Closed At',
            'Store',
            'Register',
            'Cashier',
            'Opening Cash',
            'Closing Cash',
            'Expected Cash',
            'Variance',
            'Sales Count',
            'Status',
        ];
    }

    public function map($shift): array
    {
        return [
            $shift->id,
            $shift->opened_at->format('Y-m-d H:i:s'),
            $shift->closed_at ? $shift->closed_at->format('Y-m-d H:i:s') : 'Still Open',
            $shift->store->name,
            $shift->register->name,
            $shift->cashier->name,
            $shift->opening_cash_rp,
            $shift->closing_cash_rp ?? 0,
            $shift->expected_cash_rp ?? 0,
            $shift->difference_rp ?? 0,
            $shift->sales->count(),
            $shift->status,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Shift Report';
    }
}
