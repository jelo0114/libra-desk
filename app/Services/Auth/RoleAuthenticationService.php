<?php

namespace App\Services\Auth;

use App\Models\ActivityLog;
use App\Models\EmailVerification;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleAuthenticationService
{
    private const MAX_ACCOUNT_ATTEMPTS = 3;

    private const MAX_IP_ATTEMPTS = 20;

    private const DECAY_SECONDS = 60;

    /**
     * Authenticate either account type and apply shared account/IP throttles.
     *
     * @throws ValidationException
     */
    public function authenticate(
        Request $request,
        string $username,
        string $accessCode,
        bool $remember,
    ): User {
        $keys = $this->limiterKeys($username, $request->ip());
        $lockout = $this->activeLockout($keys, $username);

        if ($lockout !== null) {
            $request->session()->put('auth.login.last_username', trim($username));
            throw ValidationException::withMessages([
                'username' => $this->lockoutMessage($lockout['seconds']),
            ]);
        }

        $authenticated = Auth::attempt([
            'username' => $username,
            'password' => $accessCode,
        ], $remember);

        $user = Auth::user();
        if (
            $authenticated
            && $user instanceof User
            && $user->isBorrower()
            && EmailVerification::query()->where('user_id', $user->getKey())->exists()
        ) {
            Auth::guard('web')->logout();
            Cookie::queue(Cookie::forget(Auth::guard('web')->getRecallerName()));
            $request->session()->regenerate();
            $request->session()->put('pending_email_verification_user_id', $user->getKey());

            throw ValidationException::withMessages([
                'username' => 'Please verify your email address before logging in.',
            ]);
        }

        if (! $authenticated || ! $user instanceof User || ($user->isBorrower() && $user->status !== 'Active')) {
            if ($authenticated) {
                Auth::guard('web')->logout();
                Cookie::queue(Cookie::forget(Auth::guard('web')->getRecallerName()));
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $this->recordFailedAttempt($request, $username, $keys);

            throw ValidationException::withMessages([
                'username' => $this->failureMessage($keys),
            ]);
        }

        RateLimiter::clear($keys['account_attempts']);
        RateLimiter::clear($keys['account_lockout']);
        RateLimiter::clear($keys['ip_attempts']);
        RateLimiter::clear($keys['ip_lockout']);
        $request->session()->forget('auth.login.last_username');
        $request->session()->forget('pending_email_verification_user_id');
        $request->session()->regenerate();

        $this->recordSecurityEvent(
            request: $request,
            action: 'Successful login',
            description: "Successful {$user->role} login.",
            username: $username,
            user: $user,
        );

        return $user;
    }

    /**
     * Return the active lockout for a username and client IP, if present.
     *
     * @return array{username: string, seconds: int, scope: 'account'|'ip'}|null
     */
    public function lockoutState(Request $request, ?string $username): ?array
    {
        if (! is_string($username) || trim($username) === '') {
            return null;
        }

        return $this->activeLockout(
            $this->limiterKeys($username, $request->ip()),
            trim($username),
        );
    }

    /**
     * @param  array{account_attempts: string, account_lockout: string, ip_attempts: string, ip_lockout: string}  $keys
     */
    private function recordFailedAttempt(Request $request, string $username, array $keys): void
    {
        $request->session()->put('auth.login.last_username', trim($username));
        RateLimiter::hit($keys['account_attempts'], self::DECAY_SECONDS);
        RateLimiter::hit($keys['ip_attempts'], self::DECAY_SECONDS);

        $accountAttempts = RateLimiter::attempts($keys['account_attempts']);
        $ipAttempts = RateLimiter::attempts($keys['ip_attempts']);
        $this->recordSecurityEvent(
            request: $request,
            action: 'Failed login attempt',
            description: 'A login attempt failed.',
            username: $username,
            extra: ['account_attempt' => $accountAttempts],
        );

        if ($accountAttempts >= self::MAX_ACCOUNT_ATTEMPTS) {
            $this->startLockout($keys['account_lockout'], $keys['account_attempts']);
            event(new Lockout($request));
            $this->recordLockoutEvent($request, $username, 'account');
        }

        if ($ipAttempts >= self::MAX_IP_ATTEMPTS) {
            $this->startLockout($keys['ip_lockout'], $keys['ip_attempts']);
            event(new Lockout($request));
            $this->recordLockoutEvent($request, $username, 'ip');
        }
    }

    /**
     * @param  array{account_attempts: string, account_lockout: string, ip_attempts: string, ip_lockout: string}  $keys
     */
    private function failureMessage(array $keys): string
    {
        if (RateLimiter::tooManyAttempts($keys['account_lockout'], 1)
            && RateLimiter::availableIn($keys['account_lockout']) > 0) {
            return 'Too many failed login attempts. Please try again after 1 minute.';
        }

        $ipLockoutSeconds = RateLimiter::availableIn($keys['ip_lockout']);
        if (RateLimiter::tooManyAttempts($keys['ip_lockout'], 1) && $ipLockoutSeconds > 0) {
            return $this->lockoutMessage($ipLockoutSeconds);
        }

        $attempts = RateLimiter::attempts($keys['account_attempts']);
        $remaining = max(0, self::MAX_ACCOUNT_ATTEMPTS - $attempts);

        return "Invalid username or password. You have {$remaining} attempts remaining.";
    }

    /**
     * @param  array{account_attempts: string, account_lockout: string, ip_attempts: string, ip_lockout: string}  $keys
     * @return array{username: string, seconds: int, scope: 'account'|'ip'}|null
     */
    private function activeLockout(array $keys, string $username): ?array
    {
        $ipSeconds = RateLimiter::availableIn($keys['ip_lockout']);
        if (RateLimiter::tooManyAttempts($keys['ip_lockout'], 1) && $ipSeconds > 0) {
            return [
                'username' => $username,
                'seconds' => $ipSeconds,
                'scope' => 'ip',
            ];
        }

        $accountSeconds = RateLimiter::availableIn($keys['account_lockout']);
        if (RateLimiter::tooManyAttempts($keys['account_lockout'], 1) && $accountSeconds > 0) {
            return [
                'username' => $username,
                'seconds' => $accountSeconds,
                'scope' => 'account',
            ];
        }

        return null;
    }

    private function startLockout(string $key, string $attemptKey): void
    {
        RateLimiter::clear($attemptKey);
        RateLimiter::clear($key);
        RateLimiter::hit($key, self::DECAY_SECONDS);
    }

    private function lockoutMessage(int $seconds): string
    {
        $seconds = max(1, $seconds);

        return sprintf(
            'Login temporarily locked. Please try again in %02d:%02d.',
            intdiv($seconds, 60),
            $seconds % 60,
        );
    }

    /**
     * @return array{account_attempts: string, account_lockout: string, ip_attempts: string, ip_lockout: string}
     */
    private function limiterKeys(string $username, ?string $ip): array
    {
        $normalizedUsername = Str::transliterate(Str::lower(trim($username)));
        $client = hash('sha256', $ip ?? 'unknown');
        $account = hash('sha256', $normalizedUsername);

        return [
            'account_attempts' => 'auth:login:account:attempts:'.$account,
            'account_lockout' => 'auth:login:account:lockout:'.$account,
            'ip_attempts' => 'auth:login:ip:attempts:'.$client,
            'ip_lockout' => 'auth:login:ip:lockout:'.$client,
        ];
    }

    private function recordLockoutEvent(Request $request, string $username, string $scope): void
    {
        $this->recordSecurityEvent(
            request: $request,
            action: 'Login temporarily locked',
            description: "Login attempts were temporarily locked at the {$scope} level.",
            username: $username,
            extra: ['lockout_scope' => $scope, 'lockout_seconds' => self::DECAY_SECONDS],
        );
    }

    /**
     * Record security events without ever storing passwords or authentication tokens.
     *
     * @param  array<string, mixed>  $extra
     */
    private function recordSecurityEvent(
        Request $request,
        string $action,
        string $description,
        string $username,
        ?User $user = null,
        array $extra = [],
    ): void {
        $safeUsername = Str::limit(
            preg_replace('/[\r\n\t]+/', ' ', trim($username)) ?? '',
            255,
            '',
        );
        $details = [
            'Username: '.$safeUsername,
            'IP address: '.($request->ip() ?? 'unknown'),
        ];

        foreach ($extra as $key => $value) {
            if (is_scalar($value)) {
                $details[] = Str::headline($key).': '.$value;
            }
        }

        ActivityLog::query()->create([
            'user_id' => $user?->getKey(),
            'action' => $action,
            'description' => $description.' '.implode('; ', $details),
            'created_at' => now('Asia/Manila'),
        ]);
    }
}
