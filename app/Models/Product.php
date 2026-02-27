<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Product extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'name',
        'sku',
        'barcode',
        'unit_type',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'sku', 'barcode', 'unit_type'])
            ->logOnlyDirty();
    }

    // Relationships
    public function storeProducts(): HasMany
    {
        return $this->hasMany(StoreProduct::class);
    }

    // Helper Methods
    public function isWeight(): bool
    {
        return $this->unit_type === 'WEIGHT';
    }

    public function isEach(): bool
    {
        return $this->unit_type === 'EACH';
    }

    public function getUnitLabelAttribute(): string
    {
        return $this->unit_type === 'WEIGHT' ? 'gram' : 'unit';
    }
}
