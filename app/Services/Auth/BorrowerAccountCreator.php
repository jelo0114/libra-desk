<?php

namespace App\Services\Auth;

use App\Models\ActivityLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BorrowerAccountCreator
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array{name: string, username: string, email: string, password_hash: string}  $pending
     */
    public function create(array $pending): User
    {
        try {
            return DB::transaction(function () use ($pending): User {
                if (User::query()->where('email', $pending['email'])->exists()) {
                    throw ValidationException::withMessages([
                        'code' => 'This email address is already registered. Change your email to continue.',
                    ]);
                }

                if (User::query()->where('username', $pending['username'])->exists()) {
                    throw ValidationException::withMessages([
                        'code' => 'This username is no longer available. Please start registration again.',
                    ]);
                }

                DB::table('users')->orderBy('id')->lockForUpdate()->first();

                $year = now()->format('Y');
                $prefix = "LD-{$year}-";
                $latestBorrowerId = DB::table('users')
                    ->where('role', User::ROLE_BORROWER)
                    ->where('borrower_id', 'like', $prefix.'%')
                    ->orderByDesc('borrower_id')
                    ->value('borrower_id');

                $sequence = 1;
                if (is_string($latestBorrowerId)
                    && preg_match('/^LD-\d{4}-(\d+)$/', $latestBorrowerId, $matches) === 1) {
                    $sequence = (int) $matches[1] + 1;
                }

                do {
                    $borrowerId = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
                    $sequence++;
                } while (DB::table('users')->where('borrower_id', $borrowerId)->exists());

                $borrower = new User;
                $borrower->name = $pending['name'];
                $borrower->username = $pending['username'];
                $borrower->email = $pending['email'];
                $borrower->password = $pending['password_hash'];
                $borrower->email_verified_at = now();
                $borrower->role = User::ROLE_BORROWER;
                $borrower->borrower_id = $borrowerId;
                $borrower->status = SystemSetting::query()->find(1)?->default_borrower_status ?? 'Active';
                $borrower->save();

                ActivityLog::query()->create([
                    'user_id' => $borrower->getKey(),
                    'action' => 'Borrower account registered',
                    'description' => "Created borrower account {$borrower->borrower_id}.",
                    'created_at' => now(),
                ]);
                $this->notifications->sendToAdmins(
                    'new_borrower_registration',
                    'New borrower registration',
                    "{$borrower->name} registered as borrower {$borrower->borrower_id}.",
                    'borrower-registered-'.$borrower->getKey(),
                );

                return $borrower;
            }, 3);
        } catch (QueryException $exception) {
            if (User::query()->where('email', $pending['email'])->exists()) {
                throw ValidationException::withMessages([
                    'code' => 'This email address is already registered. Change your email to continue.',
                ]);
            }

            if (User::query()->where('username', $pending['username'])->exists()) {
                throw ValidationException::withMessages([
                    'code' => 'This username is no longer available. Please start registration again.',
                ]);
            }

            throw $exception;
        }
    }
}
