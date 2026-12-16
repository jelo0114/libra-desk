<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'borrowing_id',
    'borrower_id',
    'amount',
    'reason',
    'status',
    'paid_at',
    'fine_type',
    'overdue_days',
    'paid_to',
    'receipt_number',
])]
class Fine extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'overdue_days' => 'integer',
        ];
    }

    public function borrowing(): BelongsTo
    {
        return $this->belongsTo(Borrowing::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function paidToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_to');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FinePayment::class);
    }
}
