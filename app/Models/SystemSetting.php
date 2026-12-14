<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'system_name',
    'timezone',
    'currency',
    'allow_borrower_registration',
    'default_borrower_status',
    'maintenance_mode',
    'low_stock_threshold',
    'reminder_days_before',
    'reminder_send_time',
    'overdue_reminder_interval_days',
    'admin_notification_preferences',
])]
class SystemSetting extends Model
{
    protected function casts(): array
    {
        return [
            'allow_borrower_registration' => 'boolean',
            'maintenance_mode' => 'boolean',
            'low_stock_threshold' => 'integer',
            'reminder_days_before' => 'array',
            'overdue_reminder_interval_days' => 'integer',
            'admin_notification_preferences' => 'array',
        ];
    }
}
