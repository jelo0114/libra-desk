<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserSetting;
use App\Models\SystemSetting;

class NotificationService
{
    public function send(
        User $user,
        string $type,
        string $title,
        string $message,
        string $eventKey,
    ): void {
        $preferences = UserSetting::query()->find($user->getKey())?->effectiveNotificationPreferences()
            ?? UserSetting::DEFAULT_NOTIFICATION_PREFERENCES;

        $preferenceKey = match ($type) {
            'borrowing' => 'borrowing_request_updates',
            'returns' => 'return_request_updates',
            'reminders' => 'due_date_reminders',
            'fines' => 'fine_notifications',
            default => $type,
        };

        if (! in_array($type, ['account_security', 'security'], true)
            && ($preferences[$preferenceKey] ?? true) === false) {
            return;
        }

        UserNotification::query()->firstOrCreate(
            ['event_key' => $eventKey],
            [
                'user_id' => $user->getKey(),
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ],
        );
    }

    public function sendToAdmins(string $type, string $title, string $message, string $eventKey): void
    {
        $preferenceKey = match ($type) {
            'borrowing' => 'new_borrowing_requests',
            'returns' => 'new_return_requests',
            default => $type,
        };
        $preferences = SystemSetting::query()->find(1)?->admin_notification_preferences ?? [];

        if (($preferences[$preferenceKey] ?? true) === false) {
            return;
        }

        User::query()
            ->where('role', User::ROLE_ADMIN)
            ->orderBy('id')
            ->each(function (User $admin) use ($type, $title, $message, $eventKey): void {
                UserNotification::query()->firstOrCreate(
                    ['event_key' => $eventKey.'-admin-'.$admin->getKey()],
                    [
                        'user_id' => $admin->getKey(),
                        'type' => $type,
                        'title' => $title,
                        'message' => $message,
                    ],
                );
            });
    }

    public function notifyLowInventory(Book $book, string $eventKey): void
    {
        $threshold = SystemSetting::query()->find(1)?->low_stock_threshold ?? 5;

        if ($book->available_copies <= $threshold) {
            $this->sendToAdmins(
                'low_book_inventory',
                'Low book inventory',
                "\"{$book->title}\" has {$book->available_copies} available copies.",
                $eventKey,
            );
        }
    }
}
