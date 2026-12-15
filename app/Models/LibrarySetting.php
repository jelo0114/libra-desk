<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'library_name',
    'logo_path',
    'address',
    'contact_number',
    'email_address',
    'librarian_name',
    'opening_time',
    'closing_time',
    'operating_days',
    'gcash_account_name',
    'gcash_account_number',
])]
class LibrarySetting extends Model
{
    protected function casts(): array
    {
        return [
            'operating_days' => 'array',
        ];
    }
}
