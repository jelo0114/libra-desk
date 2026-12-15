<?php

namespace App\Services\Auth;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PendingBorrowerRegistrationStore
{
    private const CACHE_STORE = 'file';

    private const REGISTRATION_TTL_MINUTES = 30;

    /**
     * @param  array<string, mixed>  $registration
     */
    public function create(string $email, array $registration): ?string
    {
        $token = Str::random(64);
        $expiresAt = now()->addMinutes(self::REGISTRATION_TTL_MINUTES);

        if (! $this->cache()->add($this->emailKey($email), $token, $expiresAt)) {
            return null;
        }

        $this->cache()->put($this->registrationKey($token), $registration, $expiresAt);

        return $token;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(string $token): ?array
    {
        $registration = $this->cache()->get($this->registrationKey($token));

        return is_array($registration) ? $registration : null;
    }

    /**
     * @param  array<string, mixed>  $registration
     */
    public function save(string $token, array $registration): void
    {
        $expiresAt = now()->addMinutes(self::REGISTRATION_TTL_MINUTES);
        $this->cache()->put($this->registrationKey($token), $registration, $expiresAt);

        $emailKey = $this->emailKey((string) $registration['email']);
        if ($this->cache()->get($emailKey) === $token) {
            $this->cache()->put($emailKey, $token, $expiresAt);
        }
    }

    public function reserveEmail(string $email, string $token): bool
    {
        $emailKey = $this->emailKey($email);
        if ($this->cache()->get($emailKey) === $token) {
            return true;
        }

        return $this->cache()->add(
            $emailKey,
            $token,
            now()->addMinutes(self::REGISTRATION_TTL_MINUTES),
        );
    }

    public function forget(string $token, string $email): void
    {
        $this->cache()->forget($this->registrationKey($token));
        $emailKey = $this->emailKey($email);

        if ($this->cache()->get($emailKey) === $token) {
            $this->cache()->forget($emailKey);
        }
    }

    public function releaseEmail(string $email, string $token): void
    {
        $emailKey = $this->emailKey($email);

        if ($this->cache()->get($emailKey) === $token) {
            $this->cache()->forget($emailKey);
        }
    }

    public function withLock(string $token, Closure $callback): mixed
    {
        return $this->cache()
            ->lock($this->registrationKey($token).':lock', 15)
            ->block(10, $callback);
    }

    private function registrationKey(string $token): string
    {
        return 'pending-borrower-registration:'.hash('sha256', $token);
    }

    private function emailKey(string $email): string
    {
        return 'pending-borrower-email:'.hash('sha256', mb_strtolower(trim($email)));
    }

    private function cache(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store(self::CACHE_STORE);
    }
}
