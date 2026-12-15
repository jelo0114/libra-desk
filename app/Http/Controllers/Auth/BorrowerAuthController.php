<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\RoleAuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerAuthController extends Controller
{
    public function __construct(
        private readonly RoleAuthenticationService $authService,
    ) {}

    /**
     * Display the shared login page.
     */
    public function create(Request $request): Response
    {
        $lastUsername = $request->session()->get('auth.login.last_username');
        $pendingVerificationUserId = $request->session()->get('pending_email_verification_user_id');
        $lockout = $this->authService->lockoutState(
            $request,
            is_string($lastUsername) ? $lastUsername : null,
        );
        $verificationResendAvailable = is_numeric($pendingVerificationUserId)
            && User::query()
                ->whereKey($pendingVerificationUserId)
                ->where('role', User::ROLE_BORROWER)
                ->whereHas('emailVerification')
                ->exists();

        if ($lockout === null) {
            $request->session()->forget('auth.login.last_username');
        }

        return Inertia::render('Auth/BorrowerLogin', [
            'status' => session('status'),
            'lockout' => $lockout,
            'verificationResendAvailable' => $verificationResendAvailable,
            'csrfToken' => csrf_token(),
            'oldUsername' => old('username', ''),
        ]);
    }

    /**
     * Authenticate either an administrator or a borrower.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = $this->authService->authenticate(
            request: $request,
            username: $validated['username'],
            accessCode: $validated['access_code'],
            remember: $request->shouldRemember(),
        );

        $request->session()->flash('auth.remembered_login', [
            'username' => $user->username,
            'remember' => $request->shouldRemember(),
        ]);

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'borrower.dashboard');
    }
}
