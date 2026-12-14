<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'damaged_book_fine',
    'destroyed_book_fine',
    'lost_book_fine',
    'use_replacement_cost_for_destroyed',
    'use_replacement_cost_for_lost',
])]
class FineSetting extends Model
{
    protected function casts(): array
    {
        return [
            'damaged_book_fine' => 'decimal:2',
            'destroyed_book_fine' => 'decimal:2',
            'lost_book_fine' => 'decimal:2',
            'use_replacement_cost_for_destroyed' => 'boolean',
            'use_replacement_cost_for_lost' => 'boolean',
        ];
    }
}
