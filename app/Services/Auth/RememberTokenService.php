<?php

namespace App\Services\Auth;

use App\Models\RememberToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class RememberTokenService
{
    public const COOKIE_NAME = 'libra_remember_token';

    public const ACCOUNT_COOKIE_NAME = 'libra_remembered_account';

    private const DAYS = 30;

    public function issue(User $user, Request $request): void
    {
        $selector = bin2hex(random_bytes(16));
        $rawToken = bin2hex(random_bytes(32));

        RememberToken::query()->create([
            'user_id' => $user->getKey(),
            'selector' => $selector,
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => now()->addDays(self::DAYS),
            'created_at' => now(),
        ]);

        Cookie::queue(
            Cookie::make(
                name: self::COOKIE_NAME,
                value: "{$selector}:{$rawToken}",
                minutes: self::DAYS * 24 * 60,
                path: '/',
                domain: null,
                secure: (bool) config('session.secure'),
                httpOnly: true,
                raw: false,
                sameSite: 'lax',
            )
        );
    }

    public function rememberAccountOnDevice(User $user, Request $request): void
    {
        $payload = json_encode([
            'name' => $user->name,
            'username' => $user->username,
        ], JSON_THROW_ON_ERROR);

        Cookie::queue(
            Cookie::make(
                name: self::ACCOUNT_COOKIE_NAME,
                value: $payload,
                minutes: self::DAYS * 24 * 60,
                path: '/',
                domain: null,
                secure: (bool) config('session.secure'),
                httpOnly: true,
                raw: false,
                sameSite: 'lax',
            )
        );
    }

    public function getRememberedAccount(Request $request): ?array
    {
        $raw = $request->cookie(self::ACCOUNT_COOKIE_NAME);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || empty($data['username'])) {
            return null;
        }

        $username = (string) $data['username'];
        if (! User::query()->where('username', $username)->exists()) {
            $this->forgetAccountOnDevice();

            return null;
        }

        return [
            'name' => (string) ($data['name'] ?? $username),
            'username' => $username,
        ];
    }

    public function forgetAccountOnDevice(): void
    {
        Cookie::queue(Cookie::forget(self::ACCOUNT_COOKIE_NAME));
    }

    public function authenticateFromRequest(Request $request): void
    {
        $cookie = $request->cookie(self::COOKIE_NAME);
        if (! is_string($cookie) || ! str_contains($cookie, ':')) {
            return;
        }

        [$selector, $rawToken] = explode(':', $cookie, 2);
        if ($selector === '' || $rawToken === '') {
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));

            return;
        }

        $record = RememberToken::query()->where('selector', $selector)->first();
        if (! $record) {
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));

            return;
        }

        // Reuse of an already-rotated/revoked token -> revoke all tokens for this user
        if ($record->revoked_at !== null) {
            RememberToken::query()
                ->where('user_id', $record->user_id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));

            return;
        }

        if ($record->expires_at->isPast() || ! hash_equals($record->token_hash, hash('sha256', $rawToken))) {
            $record->update(['revoked_at' => now()]);
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));

            return;
        }

        $user = User::query()->find($record->user_id);
        if (! $user) {
            $record->update(['revoked_at' => now()]);
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));

            return;
        }

        // Rotate token on each use
        $record->update([
            'last_used_at' => now(),
            'revoked_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->issue($user, $request);
    }

    public function revokeCookieToken(Request $request): void
    {
        $cookie = $request->cookie(self::COOKIE_NAME);
        if (is_string($cookie) && str_contains($cookie, ':')) {
            [$selector] = explode(':', $cookie, 2);
            RememberToken::query()
                ->where('selector', $selector)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        Cookie::queue(Cookie::forget(self::COOKIE_NAME));
    }

    public function revokeAllForUser(User $user): void
    {
        RememberToken::query()
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }
}
