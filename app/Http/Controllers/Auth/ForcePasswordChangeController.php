<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\RememberTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ForcePasswordChangeController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'borrower.dashboard');
        }

        return Inertia::render('Auth/ForcePasswordChange');
    }

    public function update(Request $request, RememberTokenService $rememberTokens): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ]);

        if ($validated['password'] === 'libradeskborrower01!') {
            throw ValidationException::withMessages([
                'password' => 'Your new password cannot be the default reset password.',
            ]);
        }

        $user = $request->user();
        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        $rememberTokens->revokeAllForUser($user);

        return redirect()
            ->route($user->isAdmin() ? 'admin.dashboard' : 'borrower.dashboard')
            ->with('status', 'Password changed successfully.');
    }
}
