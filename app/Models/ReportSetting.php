<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'report_header',
    'show_library_logo',
    'librarian_name',
    'show_signature_section',
    'paper_size',
    'orientation',
    'date_format',
    'time_format',
])]
class ReportSetting extends Model
{
    protected function casts(): array
    {
        return [
            'show_library_logo' => 'boolean',
            'show_signature_section' => 'boolean',
        ];
    }
}
