<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;

class NotificationDestination
{
    public function for(UserNotification $notification, User $user): ?string
    {
        $type = strtolower($notification->type);
        $title = strtolower($notification->title);

        if ($user->isAdmin()) {
            return match (true) {
                $type === 'new_borrower_registration' => '/admin_dashboard/borrowers',
                $type === 'borrowing' => '/admin_dashboard/requests',
                $type === 'returns' && str_contains($title, 'new return') => '/admin_dashboard/returns',
                $type === 'fine_payment_updates' => '/admin_dashboard/fines',
                $type === 'low_book_inventory' => '/admin_dashboard/books',
                $type === 'overdue_books' => '/admin_dashboard/overdue',
                default => null,
            };
        }

        return match (true) {
            $type === 'borrowing' && str_contains($title, 'pickup') => '/borrower_dashboard/borrowings',
            $type === 'borrowing' => '/borrower_dashboard/requests',
            $type === 'fines' => '/borrower_dashboard/fines',
            $type === 'returns' && str_contains($title, 'rejected') => '/borrower_dashboard/returns',
            default => null,
        };
    }
}
