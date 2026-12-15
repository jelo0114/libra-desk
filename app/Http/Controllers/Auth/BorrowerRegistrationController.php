<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\BorrowerRegisterRequest;
use App\Models\ActivityLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Auth\EmailVerificationMailer;
use App\Services\Auth\PendingBorrowerRegistrationStore;
use App\Services\NotificationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class BorrowerRegistrationController extends Controller
{
    private const PENDING_TOKEN_SESSION_KEY = 'pending_email_verification_token';

    private const CODE_TTL_MINUTES = 10;

    public function create(): Response
    {
        abort_unless(SystemSetting::query()->find(1)?->allow_borrower_registration ?? true, 403, 'Borrower registration is currently disabled.');

        return Inertia::render('Auth/BorrowerRegister');
    }

    public function store(
        BorrowerRegisterRequest $request,
        EmailVerificationMailer $mailer,
        PendingBorrowerRegistrationStore $pendingRegistrations,
    ): RedirectResponse {
        abort_unless(SystemSetting::query()->find(1)?->allow_borrower_registration ?? true, 403, 'Borrower registration is currently disabled.');

        $validated = $request->validated();
        $code = $this->generateCode();
        $pending = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password_hash' => Hash::make($validated['access_code']),
            'verification_code_hash' => Hash::make($code),
            'expires_at' => now()->toIso8601String(),
            'last_sent_at' => null,
            'attempts' => 0,
        ];
        $token = $pendingRegistrations->create($pending['email'], $pending);

        if ($token === null) {
            throw ValidationException::withMessages([
                'email' => 'This email address is already being verified.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put(self::PENDING_TOKEN_SESSION_KEY, $token);

        try {
            $mailer->send($pending['email'], $pending['name'], $code);
        } catch (Throwable $exception) {
            $pendingRegistrations->save($token, $pending);
            Log::error('Initial borrower email verification delivery failed.', [
                'exception' => $exception,
            ]);

            return redirect()
                ->route('verification.notice')
                ->with('status', "We couldn't send your verification email. Please try again.");
        }

        $sentAt = now();
        $pending['expires_at'] = $sentAt->copy()->addMinutes(self::CODE_TTL_MINUTES)->toIso8601String();
        $pending['last_sent_at'] = $sentAt->toIso8601String();
        $pendingRegistrations->save($token, $pending);

        return redirect()
            ->route('verification.notice')
            ->with('status', "We've sent a 6-digit verification code to your email address.");
    }

    /**
     * @param  array<string, mixed>  $pending
     */
    public static function createVerifiedBorrower(
        array $pending,
        NotificationService $notifications,
    ): User {
        try {
            return DB::transaction(function () use ($pending, $notifications): User {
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
                $notifications->sendToAdmins(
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

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
