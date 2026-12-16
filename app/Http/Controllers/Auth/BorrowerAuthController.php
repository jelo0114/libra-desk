<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\RememberTokenService;
use App\Services\Auth\RoleAuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerAuthController extends Controller
{
    public function __construct(
        private readonly RoleAuthenticationService $authService,
        private readonly RememberTokenService $rememberTokens,
    ) {}

    public function create(Request $request): Response
    {
        return Inertia::render('Auth/BorrowerLogin', [
            'status' => session('status'),
            'rememberedAccount' => $this->rememberTokens->getRememberedAccount($request),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $remember = (bool) ($validated['remember'] ?? false);

        $user = $this->authService->authenticate(
            request: $request,
            username: $validated['username'],
            accessCode: $validated['access_code'],
            remember: false,
            requiredRole: null,
            throttlePrefix: 'login',
            failureMessage: 'Invalid username or access code.',
        );

        $this->rememberTokens->rememberAccountOnDevice($user, $request);

        if ($remember) {
            $this->rememberTokens->issue($user, $request);
        } else {
            $this->rememberTokens->revokeCookieToken($request);
        }

        if ($user->must_change_password) {
            return redirect()->route('password.force.edit');
        }

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'borrower.dashboard');
    }

    public function forgetAccount(): RedirectResponse
    {
        $this->rememberTokens->forgetAccountOnDevice();

        return redirect()->route('login');
    }
}
