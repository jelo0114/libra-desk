<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'book_code',
    'category_id',
    'title',
    'author',
    'isbn',
    'description',
    'publication_year',
    'total_copies',
    'available_copies',
    'cover_image',
    'damaged_copies',
    'destroyed_copies',
    'lost_copies',
    'replacement_cost',
])]
class Book extends Model
{
    protected function casts(): array
    {
        return [
            'publication_year' => 'integer',
            'total_copies' => 'integer',
            'available_copies' => 'integer',
            'damaged_copies' => 'integer',
            'destroyed_copies' => 'integer',
            'lost_copies' => 'integer',
            'replacement_cost' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function borrowingRequests(): HasMany
    {
        return $this->hasMany(BorrowingRequest::class);
    }

    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }
}
