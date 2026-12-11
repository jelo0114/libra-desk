<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\RoleAuthenticationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerAuthController extends Controller
{
    public function __construct(
        private readonly RoleAuthenticationService $authService,
    ) {}

    /**
     * Display the borrower login page.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/BorrowerLogin', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming borrower authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = $this->authService->authenticate(
            request: $request,
            username: $validated['username'],
            accessCode: $validated['access_code'],
            remember: (bool) ($validated['remember'] ?? false),
            requiredRole: null,
            throttlePrefix: 'login',
            failureMessage: 'Invalid username or access code.',
        );

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'borrower.dashboard');
    }
}
