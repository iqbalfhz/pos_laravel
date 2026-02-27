<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CashMovement extends Model
{
    use LogsActivity;

    protected $fillable = [
        'shift_id',
        'type',
        'amount_rp',
        'note',
        'approved_by',
    ];

    protected $casts = [
        'amount_rp' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['type', 'amount_rp', 'note'])
            ->logOnlyDirty();
    }

    // Relationships
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Helper Methods
    public function isCashIn(): bool
    {
        return $this->type === 'IN';
    }

    public function isCashOut(): bool
    {
        return $this->type === 'OUT';
    }
}
