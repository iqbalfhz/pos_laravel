<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class StoreProduct extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'store_id',
        'product_id',
        'price_per_unit_rp',
        'cost_per_unit_rp',
        'is_active',
    ];

    protected $casts = [
        'price_per_unit_rp' => 'integer',
        'cost_per_unit_rp' => 'integer',
        'is_active' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['price_per_unit_rp', 'cost_per_unit_rp', 'is_active'])
            ->logOnlyDirty();
    }

    // Relationships
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    // Helper Methods
    public function getMarginRpAttribute(): int
    {
        if (! $this->cost_per_unit_rp) {
            return 0;
        }

        return $this->price_per_unit_rp - $this->cost_per_unit_rp;
    }

    public function getMarginPercentageAttribute(): float
    {
        if (! $this->cost_per_unit_rp) {
            return 0;
        }

        return ($this->margin_rp / $this->cost_per_unit_rp) * 100;
    }
}
