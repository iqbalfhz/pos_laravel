<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'store_product_id',
        'qty_units',
        'price_per_unit_rp',
        'cost_per_unit_rp',
        'subtotal_rp',
    ];

    protected $casts = [
        'qty_units' => 'integer',
        'price_per_unit_rp' => 'integer',
        'cost_per_unit_rp' => 'integer',
        'subtotal_rp' => 'integer',
    ];

    // Relationships
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }

    // Helper Methods
    public function getProfitRpAttribute(): int
    {
        if (! $this->cost_per_unit_rp) {
            return 0;
        }
        $totalCost = $this->qty_units * $this->cost_per_unit_rp;

        return $this->subtotal_rp - $totalCost;
    }
}
