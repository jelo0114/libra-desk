<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleAuthenticationService
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    /**
     * Authenticate a user for a specific role with rate limiting and session regeneration.
     *
     * @throws ValidationException
     */
    public function authenticate(
        Request $request,
        string $username,
        string $accessCode,
        bool $remember,
        ?string $requiredRole,
        string $throttlePrefix,
        string $failureMessage,
    ): User {
        $throttleKey = $this->throttleKey($throttlePrefix, $username, $request->ip());

        $this->ensureIsNotRateLimited($request, $throttleKey);

        $credentials = [
            'username' => $username,
            'password' => $accessCode,
        ];

        if ($requiredRole !== null) {
            $credentials['role'] = $requiredRole;
        }

        $authenticated = Auth::attempt($credentials, $remember);

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'username' => $failureMessage,
            ]);
        }

        // Defense-in-depth check that the authenticated user carries the expected role
        $user = Auth::user();
        if (! $user instanceof User || ($requiredRole !== null && $user->role !== $requiredRole)) {
            Auth::logout();
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'username' => $failureMessage,
            ]);
        }

        if ($user->isBorrower() && $user->status !== 'Active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::clear($throttleKey);

            throw ValidationException::withMessages([
                'username' => 'This borrower account is inactive. Please contact an administrator.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return $user;
    }

    /**
     * Verify the login attempt has not exceeded the allowed rate limit.
     *
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(Request $request, string $throttleKey): void
    {
        if (! RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($throttleKey);

        throw ValidationException::withMessages([
            'username' => "Too many login attempts. Please try again in {$seconds} seconds.",
        ]);
    }

    /**
     * Build a normalized rate-limiter key scoped by portal, username, and client IP.
     */
    private function throttleKey(string $prefix, string $username, ?string $ip): string
    {
        return Str::transliterate($prefix.'|'.Str::lower(trim($username)).'|'.($ip ?? 'unknown'));
    }
}
