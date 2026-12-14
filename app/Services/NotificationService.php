<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserSetting;

class NotificationService
{
    public function send(
        User $user,
        string $type,
        string $title,
        string $message,
        string $eventKey,
    ): void {
        $preferences = UserSetting::query()->whereKey($user->getKey())->value('notification_preferences') ?? [];

        if (is_string($preferences)) {
            $preferences = json_decode($preferences, true) ?? [];
        }

        if (($preferences[$type] ?? true) === false) {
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
        User::query()
            ->where('role', User::ROLE_ADMIN)
            ->orderBy('id')
            ->each(fn (User $admin) => $this->send(
                $admin,
                $type,
                $title,
                $message,
                $eventKey.'-admin-'.$admin->getKey(),
            ));
    }
}
