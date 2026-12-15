<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'borrower_id',
    'book_id',
    'request_date',
    'status',
    'notes',
    'rejection_reason',
    'reviewed_by',
    'reviewed_at',
    'released_at',
    'requested_borrowing_date',
])]
class BorrowingRequest extends Model
{
    protected function casts(): array
    {
        return [
            'request_date' => 'datetime',
            'reviewed_at' => 'datetime',
            'released_at' => 'datetime',
            'requested_borrowing_date' => 'date',
        ];
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function borrowing(): HasOne
    {
        return $this->hasOne(Borrowing::class, 'request_id');
    }
}
