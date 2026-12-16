<?php

namespace App\Http\Middleware;

use App\Services\Auth\RememberTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RestoreRememberedSession
{
    public function __construct(
        private readonly RememberTokenService $rememberTokens,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            $this->rememberTokens->authenticateFromRequest($request);
        }

        return $next($request);
    }
}
