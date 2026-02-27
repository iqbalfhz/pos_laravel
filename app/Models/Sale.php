<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Sale extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'store_id',
        'register_id',
        'shift_id',
        'cashier_id',
        'invoice_no',
        'status',
        'subtotal_rp',
        'discount_rp',
        'tax_rp',
        'total_rp',
    ];

    protected $casts = [
        'subtotal_rp' => 'integer',
        'discount_rp' => 'integer',
        'tax_rp' => 'integer',
        'total_rp' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'total_rp'])
            ->logOnlyDirty();
    }

    // Relationships
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function register(): BelongsTo
    {
        return $this->belongsTo(Register::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // Query Scopes
    public function scopeCompleted($query)
    {
        return $query->where('status', 'COMPLETED');
    }

    public function scopeVoid($query)
    {
        return $query->where('status', 'VOID');
    }

    public function scopeRefunded($query)
    {
        return $query->where('status', 'REFUNDED');
    }

    public function scopeInDateRange($query, $from, $to)
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    public function scopeForStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    // Helper Methods
    public function isCompleted(): bool
    {
        return $this->status === 'COMPLETED';
    }

    public function isVoid(): bool
    {
        return $this->status === 'VOID';
    }

    public function isRefunded(): bool
    {
        return $this->status === 'REFUNDED';
    }
}
