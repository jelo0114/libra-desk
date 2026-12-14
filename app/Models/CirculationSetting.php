<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'borrowing_limit',
    'borrowing_days',
    'overdue_rate',
    'require_borrowing_approval',
    'require_return_confirmation',
    'exclude_weekends',
    'block_unpaid_fines',
])]
class CirculationSetting extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'borrowing_limit' => 'integer',
            'borrowing_days' => 'integer',
            'overdue_rate' => 'decimal:2',
            'require_borrowing_approval' => 'boolean',
            'require_return_confirmation' => 'boolean',
            'exclude_weekends' => 'boolean',
            'block_unpaid_fines' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }
}
