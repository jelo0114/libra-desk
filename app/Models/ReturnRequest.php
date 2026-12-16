<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'borrowing_id',
    'request_date',
    'status',
    'book_condition',
    'notes',
    'condition_notes',
    'damage_fee',
    'overdue_fee',
    'processed_by',
    'processed_at',
])]
class ReturnRequest extends Model
{
    protected function casts(): array
    {
        return [
            'request_date' => 'datetime',
            'processed_at' => 'datetime',
            'damage_fee' => 'decimal:2',
            'overdue_fee' => 'decimal:2',
        ];
    }

    public function borrowing(): BelongsTo
    {
        return $this->belongsTo(Borrowing::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ReturnRequestImage::class);
    }
}
