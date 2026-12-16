<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\BorrowerRegisterRequest;
use App\Models\SystemSetting;
use App\Services\Auth\EmailVerificationMailer;
use App\Services\Auth\PendingBorrowerRegistrationStore;
use Illuminate\Http\RedirectResponse;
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
        $request->session()->forget('pending_email_verification_user_id');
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

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
