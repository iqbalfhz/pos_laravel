<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Shift extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'store_id',
        'register_id',
        'cashier_id',
        'status',
        'opening_cash_rp',
        'closing_cash_rp',
        'expected_cash_rp',
        'difference_rp',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'opening_cash_rp' => 'integer',
        'closing_cash_rp' => 'integer',
        'expected_cash_rp' => 'integer',
        'difference_rp' => 'integer',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'closing_cash_rp', 'difference_rp'])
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

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    // Helper Methods
    public function isOpen(): bool
    {
        return $this->status === 'OPEN';
    }

    public function isClosed(): bool
    {
        return $this->status === 'CLOSED';
    }

    public function getTotalSalesRpAttribute(): int
    {
        return $this->sales()->where('status', 'COMPLETED')->sum('total_rp');
    }

    public function getTotalCashInRpAttribute(): int
    {
        return $this->cashMovements()->where('type', 'IN')->sum('amount_rp');
    }

    public function getTotalCashOutRpAttribute(): int
    {
        return $this->cashMovements()->where('type', 'OUT')->sum('amount_rp');
    }
}
