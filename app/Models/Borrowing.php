<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'request_id',
    'borrower_id',
    'book_id',
    'borrowed_date',
    'due_date',
    'returned_date',
    'status',
])]
class Borrowing extends Model
{
    protected function casts(): array
    {
        return [
            'borrowed_date' => 'datetime',
            'due_date' => 'date',
            'returned_date' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(BorrowingRequest::class, 'request_id');
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }
}
