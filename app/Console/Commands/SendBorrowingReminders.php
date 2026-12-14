<?php

namespace App\Console\Commands;

use App\Models\Borrowing;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendBorrowingReminders extends Command
{
    protected $signature = 'libra:send-borrowing-reminders';

    protected $description = 'Send due-date reminders and overdue notices to borrowers.';

    public function handle(NotificationService $notifications): int
    {
        $tomorrow = today('Asia/Manila')->addDay()->toDateString();

        Borrowing::query()
            ->with(['borrower', 'book'])
            ->whereNull('returned_date')
            ->whereDate('due_date', $tomorrow)
            ->orderBy('id')
            ->chunkById(100, function ($borrowings) use ($notifications): void {
                foreach ($borrowings as $borrowing) {
                    $notifications->send(
                        $borrowing->borrower,
                        'reminders',
                        'Book due tomorrow',
                        '"'.$borrowing->book->title.'" is due tomorrow.',
                        'due-reminder-'.$borrowing->getKey().'-'.$borrowing->due_date->toDateString(),
                    );
                }
            });

        Borrowing::query()
            ->with(['borrower', 'book'])
            ->whereNull('returned_date')
            ->whereDate('due_date', '<', today('Asia/Manila')->toDateString())
            ->orderBy('id')
            ->chunkById(100, function ($borrowings) use ($notifications): void {
                foreach ($borrowings as $borrowing) {
                    $notifications->send(
                        $borrowing->borrower,
                        'reminders',
                        'Book is overdue',
                        '"'.$borrowing->book->title.'" is overdue. Please return it as soon as possible.',
                        'overdue-notice-'.$borrowing->getKey().'-'.$borrowing->due_date->toDateString(),
                    );
                }
            });

        $this->info('Borrowing reminders processed.');

        return self::SUCCESS;
    }
}
