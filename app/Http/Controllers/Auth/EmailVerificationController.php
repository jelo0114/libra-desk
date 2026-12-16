<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailVerification;
use App\Models\User;
use App\Services\Auth\BorrowerAccountCreator;
use App\Services\Auth\EmailVerificationMailer;
use App\Services\Auth\PendingBorrowerRegistrationStore;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class EmailVerificationController extends Controller
{
    private const PENDING_TOKEN_SESSION_KEY = 'pending_email_verification_token';

    private const PENDING_USER_SESSION_KEY = 'pending_email_verification_user_id';

    private const MAX_ATTEMPTS = 5;

    private const RESEND_DELAY_SECONDS = 60;

    private const CODE_TTL_MINUTES = 10;

    public function show(Request $request, PendingBorrowerRegistrationStore $pendingRegistrations): Response|RedirectResponse
    {
        $token = $this->pendingToken($request);
        $pending = $token === null ? null : $pendingRegistrations->get($token);

        if ($pending !== null) {
            $lastSentAt = $pending['last_sent_at'] === null
                ? null
                : Carbon::parse($pending['last_sent_at']);

            return Inertia::render('Auth/VerifyEmail', [
                'email' => $this->maskEmail((string) $pending['email']),
                'status' => session('status'),
                'resendAvailableIn' => $lastSentAt === null
                    ? 0
                    : max(0, $lastSentAt->getTimestamp() + self::RESEND_DELAY_SECONDS - now()->getTimestamp()),
            ]);
        }

        $user = $this->pendingUser($request);
        if ($user === null) {
            $request->session()->forget(self::PENDING_TOKEN_SESSION_KEY);

            return redirect()->route('register');
        }

        if ($user->email_verified_at !== null) {
            $request->session()->forget(self::PENDING_USER_SESSION_KEY);

            return redirect()->route('login');
        }

        $verification = $user->emailVerification;
        if ($verification === null) {
            return redirect()->route('register');
        }

        $resendAvailableIn = $verification->last_sent_at === null
            ? 0
            : max(0, $verification->last_sent_at->getTimestamp() + self::RESEND_DELAY_SECONDS - now()->getTimestamp());

        return Inertia::render('Auth/VerifyEmail', [
            'email' => $this->maskEmail((string) $user->email),
            'status' => session('status'),
            'resendAvailableIn' => $resendAvailableIn,
        ]);
    }

    public function verify(
        Request $request,
        PendingBorrowerRegistrationStore $pendingRegistrations,
        BorrowerAccountCreator $accountCreator,
    ): RedirectResponse {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $token = $this->pendingToken($request);

        if ($token !== null) {
            return $this->verifyPendingRegistration($request, $token, $validated['code'], $pendingRegistrations, $accountCreator);
        }

        return $this->verifyLegacyRegistration($request, $validated['code']);
    }

    public function resend(
        Request $request,
        EmailVerificationMailer $mailer,
        PendingBorrowerRegistrationStore $pendingRegistrations,
    ): RedirectResponse {
        $token = $this->pendingToken($request);

        if ($token !== null) {
            return $this->resendPendingRegistration($request, $token, $mailer, $pendingRegistrations);
        }

        return $this->resendLegacyRegistration($request, $mailer);
    }

    public function changeEmail(
        Request $request,
        EmailVerificationMailer $mailer,
        PendingBorrowerRegistrationStore $pendingRegistrations,
    ): RedirectResponse {
        $token = $this->pendingToken($request);

        if ($token !== null) {
            return $this->changePendingEmail($request, $token, $mailer, $pendingRegistrations);
        }

        return $this->changeLegacyEmail($request, $mailer);
    }

    /**
     * @param  array{code: string}  $validated
     */
    private function verifyPendingRegistration(
        Request $request,
        string $token,
        string $code,
        PendingBorrowerRegistrationStore $pendingRegistrations,
        BorrowerAccountCreator $accountCreator,
    ): RedirectResponse {
        $result = $pendingRegistrations->withLock($token, function () use (
            $token,
            $code,
            $pendingRegistrations,
            $accountCreator,
        ): string {
            $pending = $pendingRegistrations->get($token);
            if ($pending === null) {
                return 'missing';
            }

            if ((int) $pending['attempts'] >= self::MAX_ATTEMPTS) {
                return 'attempts';
            }

            if (Carbon::parse((string) $pending['expires_at'])->isPast()) {
                return 'expired';
            }

            if (! Hash::check($code, (string) $pending['verification_code_hash'])) {
                $pending['attempts'] = (int) $pending['attempts'] + 1;
                $pendingRegistrations->save($token, $pending);

                return 'invalid';
            }

            $accountCreator->create($pending);
            $pendingRegistrations->forget($token, (string) $pending['email']);

            return 'verified';
        });

        if ($result === 'expired') {
            throw ValidationException::withMessages([
                'code' => 'Your verification code has expired. Please request a new one.',
            ]);
        }

        if ($result === 'attempts') {
            throw ValidationException::withMessages([
                'code' => 'Too many incorrect verification attempts. Please request a new code.',
            ]);
        }

        if ($result === 'invalid') {
            throw ValidationException::withMessages([
                'code' => 'Invalid verification code. Please try again.',
            ]);
        }

        if ($result === 'missing') {
            $request->session()->forget(self::PENDING_TOKEN_SESSION_KEY);

            return redirect()->route('register');
        }

        $request->session()->forget(self::PENDING_TOKEN_SESSION_KEY);

        return redirect()
            ->route('login')
            ->with('status', 'Your email has been successfully verified!');
    }

    private function resendPendingRegistration(
        Request $request,
        string $token,
        EmailVerificationMailer $mailer,
        PendingBorrowerRegistrationStore $pendingRegistrations,
    ): RedirectResponse {
        $result = $pendingRegistrations->withLock($token, function () use ($token, $mailer, $pendingRegistrations): string {
            $pending = $pendingRegistrations->get($token);
            if ($pending === null) {
                return 'missing';
            }

            $now = now();
            if ($pending['last_sent_at'] !== null) {
                $availableAt = Carbon::parse($pending['last_sent_at'])->addSeconds(self::RESEND_DELAY_SECONDS);
                $secondsRemaining = $availableAt->getTimestamp() - $now->getTimestamp();

                if ($secondsRemaining > 0) {
                    throw ValidationException::withMessages([
                        'resend' => "You can request another code in {$secondsRemaining} seconds.",
                    ]);
                }
            }

            $code = $this->generateCode((string) $pending['verification_code_hash']);
            $pending['verification_code_hash'] = Hash::make($code);
            $pending['expires_at'] = $now->toIso8601String();
            $pending['last_sent_at'] = null;
            $pending['attempts'] = 0;
            $pendingRegistrations->save($token, $pending);

            try {
                $mailer->send((string) $pending['email'], (string) $pending['name'], $code);
            } catch (Throwable $exception) {
                Log::error('Email verification resend failed.', [
                    'exception' => $exception,
                ]);

                return 'failed';
            }

            $sentAt = now();
            $pending['expires_at'] = $sentAt->copy()->addMinutes(self::CODE_TTL_MINUTES)->toIso8601String();
            $pending['last_sent_at'] = $sentAt->toIso8601String();
            $pendingRegistrations->save($token, $pending);

            return 'sent';
        });

        if ($result === 'missing') {
            $request->session()->forget(self::PENDING_TOKEN_SESSION_KEY);

            return redirect()->route('register');
        }

        return redirect()
            ->route('verification.notice')
            ->with('status', $result === 'sent'
                ? 'A new verification code has been sent to your email.'
                : "We couldn't send your verification email. Please try again.");
    }

    private function changePendingEmail(
        Request $request,
        string $token,
        EmailVerificationMailer $mailer,
        PendingBorrowerRegistrationStore $pendingRegistrations,
    ): RedirectResponse {
        $request->merge([
            'email' => is_string($request->input('email'))
                ? mb_strtolower(trim($request->input('email')))
                : $request->input('email'),
        ]);
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already registered.',
        ]);

        if (! $pendingRegistrations->reserveEmail($validated['email'], $token)) {
            throw ValidationException::withMessages([
                'email' => 'This email address is already being verified.',
            ]);
        }

        $result = $pendingRegistrations->withLock($token, function () use (
            $token,
            $validated,
            $mailer,
            $pendingRegistrations,
        ): string {
            $pending = $pendingRegistrations->get($token);
            if ($pending === null) {
                return 'missing';
            }

            $oldEmail = (string) $pending['email'];
            $code = $this->generateCode((string) $pending['verification_code_hash']);
            $pending['email'] = $validated['email'];
            $pending['verification_code_hash'] = Hash::make($code);
            $pending['expires_at'] = now()->toIso8601String();
            $pending['last_sent_at'] = null;
            $pending['attempts'] = 0;
            $pendingRegistrations->save($token, $pending);

            if ($oldEmail !== $pending['email']) {
                $pendingRegistrations->releaseEmail($oldEmail, $token);
            }

            try {
                $mailer->send((string) $pending['email'], (string) $pending['name'], $code);
            } catch (Throwable $exception) {
                Log::error('Email verification delivery after address change failed.', [
                    'exception' => $exception,
                ]);

                return 'failed';
            }

            $sentAt = now();
            $pending['expires_at'] = $sentAt->copy()->addMinutes(self::CODE_TTL_MINUTES)->toIso8601String();
            $pending['last_sent_at'] = $sentAt->toIso8601String();
            $pendingRegistrations->save($token, $pending);

            return 'sent';
        });

        if ($result === 'missing') {
            $pendingRegistrations->releaseEmail($validated['email'], $token);
            $request->session()->forget(self::PENDING_TOKEN_SESSION_KEY);

            return redirect()->route('register');
        }

        return redirect()
            ->route('verification.notice')
            ->with('status', $result === 'sent'
                ? 'A new verification code has been sent to your email.'
                : "We couldn't send your verification email. Please try again.");
    }

    private function verifyLegacyRegistration(Request $request, string $code): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route('register');
        }

        $result = DB::transaction(function () use ($user, $code): string {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $verification = EmailVerification::query()
                ->where('user_id', $lockedUser->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedUser->email_verified_at !== null) {
                return 'verified';
            }

            if ($verification === null) {
                return 'missing';
            }

            if ($verification->attempts >= self::MAX_ATTEMPTS) {
                return 'attempts';
            }

            if ($verification->expires_at->isPast()) {
                return 'expired';
            }

            if (! Hash::check($code, $verification->verification_code)) {
                $verification->increment('attempts');

                return 'invalid';
            }

            $lockedUser->email_verified_at = now();
            $lockedUser->save();
            $verification->delete();

            return 'verified';
        }, 3);

        if ($result === 'expired') {
            throw ValidationException::withMessages([
                'code' => 'Your verification code has expired. Please request a new one.',
            ]);
        }

        if ($result === 'attempts') {
            throw ValidationException::withMessages([
                'code' => 'Too many incorrect verification attempts. Please request a new code.',
            ]);
        }

        if ($result === 'invalid') {
            throw ValidationException::withMessages([
                'code' => 'Invalid verification code. Please try again.',
            ]);
        }

        if ($result === 'missing') {
            return redirect()->route('register');
        }

        $request->session()->forget(self::PENDING_USER_SESSION_KEY);

        return redirect()
            ->route('login')
            ->with('status', 'Your email has been successfully verified!');
    }

    private function resendLegacyRegistration(Request $request, EmailVerificationMailer $mailer): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route('register');
        }

        $result = DB::transaction(function () use ($user, $mailer): string {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            if ($lockedUser->email_verified_at !== null) {
                return 'verified';
            }

            $verification = EmailVerification::query()
                ->where('user_id', $lockedUser->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $now = now();

            if ($verification->last_sent_at !== null) {
                $availableAt = $verification->last_sent_at->copy()->addSeconds(self::RESEND_DELAY_SECONDS);
                $secondsRemaining = $availableAt->getTimestamp() - $now->getTimestamp();

                if ($secondsRemaining > 0) {
                    throw ValidationException::withMessages([
                        'resend' => "You can request another code in {$secondsRemaining} seconds.",
                    ]);
                }
            }

            $code = $this->generateCode($verification->verification_code);
            $verification->forceFill([
                'verification_code' => Hash::make($code),
                'expires_at' => $now->copy()->addMinutes(self::CODE_TTL_MINUTES),
                'attempts' => 0,
            ])->save();

            try {
                $mailer->send((string) $lockedUser->email, $lockedUser->name, $code);
            } catch (Throwable $exception) {
                $verification->forceFill([
                    'expires_at' => now(),
                    'last_sent_at' => null,
                ])->save();
                Log::error('Legacy email verification resend failed.', [
                    'user_id' => $lockedUser->getKey(),
                    'exception' => $exception,
                ]);

                return 'failed';
            }

            $sentAt = now();
            $verification->forceFill([
                'expires_at' => $sentAt->copy()->addMinutes(self::CODE_TTL_MINUTES),
                'last_sent_at' => $sentAt,
            ])->save();

            return 'sent';
        }, 3);

        if ($result === 'verified') {
            $request->session()->forget(self::PENDING_USER_SESSION_KEY);

            return redirect()
                ->route('login')
                ->with('status', 'Your email has been successfully verified!');
        }

        return redirect()
            ->route('verification.notice')
            ->with('status', $result === 'sent'
                ? 'A new verification code has been sent to your email.'
                : "We couldn't send your verification email. Please try again.");
    }

    private function changeLegacyEmail(Request $request, EmailVerificationMailer $mailer): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route('register');
        }

        $request->merge([
            'email' => is_string($request->input('email'))
                ? mb_strtolower(trim($request->input('email')))
                : $request->input('email'),
        ]);
        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already registered.',
        ]);

        $result = DB::transaction(function () use ($user, $validated, $mailer): string {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            if ($lockedUser->email_verified_at !== null) {
                return 'verified';
            }

            $verification = EmailVerification::query()
                ->where('user_id', $lockedUser->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedUser->email = $validated['email'];
            $lockedUser->email_verified_at = null;
            $lockedUser->save();

            $code = $this->generateCode($verification->verification_code);
            $verification->forceFill([
                'verification_code' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
                'last_sent_at' => null,
                'attempts' => 0,
            ])->save();

            try {
                $mailer->send((string) $lockedUser->email, $lockedUser->name, $code);
            } catch (Throwable $exception) {
                $verification->forceFill([
                    'expires_at' => now(),
                    'last_sent_at' => null,
                ])->save();
                Log::error('Legacy email verification delivery after address change failed.', [
                    'user_id' => $lockedUser->getKey(),
                    'exception' => $exception,
                ]);

                return 'failed';
            }

            $sentAt = now();
            $verification->forceFill([
                'expires_at' => $sentAt->copy()->addMinutes(self::CODE_TTL_MINUTES),
                'last_sent_at' => $sentAt,
            ])->save();

            return 'sent';
        }, 3);

        if ($result === 'verified') {
            $request->session()->forget(self::PENDING_USER_SESSION_KEY);

            return redirect()
                ->route('login')
                ->with('status', 'Your email has been successfully verified!');
        }

        return redirect()
            ->route('verification.notice')
            ->with('status', $result === 'sent'
                ? 'A new verification code has been sent to your email.'
                : "We couldn't send your verification email. Please try again.");
    }

    private function pendingToken(Request $request): ?string
    {
        $token = $request->session()->get(self::PENDING_TOKEN_SESSION_KEY);

        return is_string($token) ? $token : null;
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get(self::PENDING_USER_SESSION_KEY);
        if (! is_numeric($userId)) {
            return null;
        }

        return User::query()
            ->where('role', User::ROLE_BORROWER)
            ->find($userId);
    }

    private function maskEmail(string $email): string
    {
        [$localPart, $domain] = explode('@', $email, 2);

        return mb_substr($localPart, 0, 1)
            .str_repeat('*', max(1, mb_strlen($localPart) - 1))
            .'@'.$domain;
    }

    private function generateCode(string $previousHash): string
    {
        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Hash::check($code, $previousHash));

        return $code;
    }
}
