<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\RoleAuthenticationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminAuthController extends Controller
{
    public function __construct(
        private readonly RoleAuthenticationService $authService,
    ) {}

    /**
     * Display the administrator portal login page.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/AdminLogin', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming administrator authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->authService->authenticate(
            request: $request,
            username: $validated['username'],
            accessCode: $validated['access_code'],
            remember: (bool) ($validated['remember'] ?? false),
            requiredRole: User::ROLE_ADMIN,
            throttlePrefix: 'admin-login',
            failureMessage: 'Invalid administrator credentials. Borrower accounts cannot access this portal.',
        );

        return redirect()->route('admin.dashboard');
    }
}
