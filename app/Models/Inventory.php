<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Inventory extends Model
{
    use LogsActivity;

    protected $fillable = [
        'store_product_id',
        'stock_units',
    ];

    protected $casts = [
        'stock_units' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['stock_units'])
            ->logOnlyDirty();
    }

    // Relationships
    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }

    // Helper Methods
    public function hasStock(int $quantity): bool
    {
        return $this->stock_units >= $quantity;
    }

    public function addStock(int $quantity): void
    {
        $this->increment('stock_units', $quantity);
    }

    public function reduceStock(int $quantity): void
    {
        $this->decrement('stock_units', $quantity);
    }

    public function setStock(int $quantity): void
    {
        $this->update(['stock_units' => $quantity]);
    }
}
