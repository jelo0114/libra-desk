<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'account_preferences', 'notification_preferences'])]
class UserSetting extends Model
{
    public const DEFAULT_ACCOUNT_PREFERENCES = [
        'compact_layout' => false,
        'language' => 'en',
        'date_format' => 'm/d/Y',
        'time_format' => 'h:i:s A',
    ];

    public const DEFAULT_NOTIFICATION_PREFERENCES = [
        'borrowing_request_updates' => true,
        'return_request_updates' => true,
        'due_date_reminders' => true,
        'overdue_book_alerts' => true,
        'fine_notifications' => true,
        'library_announcements' => true,
    ];

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'account_preferences' => 'array',
            'notification_preferences' => 'array',
        ];
    }

    public function effectiveNotificationPreferences(): array
    {
        $stored = $this->notification_preferences ?? [];
        $preferences = array_replace(self::DEFAULT_NOTIFICATION_PREFERENCES, $stored);

        foreach ([
            'borrowing_request_updates' => 'borrowing',
            'return_request_updates' => 'returns',
            'due_date_reminders' => 'reminders',
            'overdue_book_alerts' => 'reminders',
            'fine_notifications' => 'fines',
        ] as $key => $legacyKey) {
            if (! array_key_exists($key, $stored) && array_key_exists($legacyKey, $stored)) {
                $preferences[$key] = (bool) $stored[$legacyKey];
            }
        }

        $preferences['borrowing'] = $preferences['borrowing_request_updates'];
        $preferences['returns'] = $preferences['return_request_updates'];
        $preferences['reminders'] = $preferences['due_date_reminders'] && $preferences['overdue_book_alerts'];
        $preferences['fines'] = $preferences['fine_notifications'];
        $preferences['account'] = true;

        return $preferences;
    }

    public function effectiveAccountPreferences(): array
    {
        $stored = $this->account_preferences ?? [];
        unset($stored['appearance']);

        return array_replace(self::DEFAULT_ACCOUNT_PREFERENCES, $stored);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
