<?php

namespace App\Console\Commands;

use App\Models\Borrowing;
use App\Models\SystemSetting;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendBorrowingReminders extends Command
{
    protected $signature = 'libra:send-borrowing-reminders';

    protected $description = 'Send due-date reminders and overdue notices to borrowers.';

    public function handle(NotificationService $notifications): int
    {
        $settings = SystemSetting::query()->find(1);
        $sendTime = substr((string) ($settings?->reminder_send_time ?? '08:00:00'), 0, 5);
        if (now('Asia/Manila')->format('H:i') !== $sendTime) {
            return self::SUCCESS;
        }

        $adminPreferences = $settings?->admin_notification_preferences ?? [];
        if (($adminPreferences['automatic_due_date_reminders'] ?? true) === false) {
            $this->info('Automatic due-date reminders are disabled.');

            return self::SUCCESS;
        }

        $reminderDays = $settings?->reminder_days_before ?? [1];
        $reminderDays = array_values(array_unique(array_filter(
            array_map('intval', $reminderDays),
            fn (int $days): bool => $days >= 0 && $days <= 365,
        )));
        $today = today('Asia/Manila');

        foreach ($reminderDays as $days) {
            $dueDate = $today->copy()->addDays($days)->toDateString();
            Borrowing::query()
                ->with(['borrower', 'book'])
                ->whereNull('returned_date')
                ->whereDate('due_date', $dueDate)
                ->orderBy('id')
                ->chunkById(100, function ($borrowings) use ($notifications, $days): void {
                    foreach ($borrowings as $borrowing) {
                        $label = $days === 0 ? 'today' : ($days === 1 ? 'tomorrow' : "in {$days} days");
                        $notifications->send(
                            $borrowing->borrower,
                            'due_date_reminders',
                            'Book due '.$label,
                            '"'.$borrowing->book->title.'" is due '.$label.'.',
                            'due-reminder-'.$borrowing->getKey().'-'.$borrowing->due_date->toDateString(),
                        );
                    }
                });
        }

        $interval = max(1, (int) ($settings?->overdue_reminder_interval_days ?? 1));
        Borrowing::query()
            ->with(['borrower', 'book'])
            ->whereNull('returned_date')
            ->whereDate('due_date', '<', today('Asia/Manila')->toDateString())
            ->orderBy('id')
            ->chunkById(100, function ($borrowings) use ($notifications, $today, $interval): void {
                foreach ($borrowings as $borrowing) {
                    $overdueDays = max(1, Carbon::parse($borrowing->due_date, 'Asia/Manila')->startOfDay()->diffInDays($today));
                    if ($overdueDays % $interval !== 0) {
                        continue;
                    }

                    $notifications->send(
                        $borrowing->borrower,
                        'overdue_book_alerts',
                        'Book is overdue',
                        '"'.$borrowing->book->title.'" is overdue. Please return it as soon as possible.',
                        'overdue-notice-'.$borrowing->getKey().'-'.$overdueDays,
                    );
                    $notifications->sendToAdmins(
                        'overdue_books',
                        'Overdue book',
                        '"'.$borrowing->book->title.'" is overdue for borrower '.$borrowing->borrower->name.'.',
                        'overdue-admin-'.$borrowing->getKey().'-'.$overdueDays,
                    );
                }
            });

        $this->info('Borrowing reminders processed.');

        return self::SUCCESS;
    }
}
