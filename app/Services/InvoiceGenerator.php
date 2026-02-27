<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Store;
use Illuminate\Support\Facades\DB;

class InvoiceGenerator
{
    /**
     * Generate invoice number: STORECODE-YYYYMMDD-XXXX
     */
    public function generate(Store $store): string
    {
        return DB::transaction(function () use ($store) {
            $date = now()->format('Ymd');
            $prefix = $store->code.'-'.$date;

            // Get last invoice number for today
            $lastInvoice = Sale::where('invoice_no', 'LIKE', $prefix.'%')
                ->orderBy('invoice_no', 'desc')
                ->lockForUpdate()
                ->first();

            if ($lastInvoice) {
                // Extract sequence number and increment
                $lastSequence = (int) substr($lastInvoice->invoice_no, -4);
                $newSequence = $lastSequence + 1;
            } else {
                $newSequence = 1;
            }

            // Format: TEA-20260211-0001
            return $prefix.'-'.str_pad($newSequence, 4, '0', STR_PAD_LEFT);
        });
    }
}
