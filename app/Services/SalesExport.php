<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        protected array $filters
    ) {}

    public function query()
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
            ->orderBy('created_at', 'desc');
    }

    public function headings(): array
    {
        return [
            'Invoice No',
            'Date',
            'Store',
            'Cashier',
            'Shift ID',
            'Items Count',
            'Subtotal',
            'Discount',
            'Tax',
            'Total',
            'Status',
        ];
    }

    public function map($sale): array
    {
        return [
            $sale->invoice_no,
            $sale->created_at->format('Y-m-d H:i:s'),
            $sale->store->name,
            $sale->cashier->name,
            $sale->shift_id,
            $sale->items->count(),
            $sale->subtotal_rp,
            $sale->discount_rp,
            $sale->tax_rp,
            $sale->total_rp,
            $sale->status,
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
        return 'Sales Report';
    }
}
