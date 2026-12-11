<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\BorrowerRegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerRegistrationController extends Controller
{
    /**
     * Display the borrower registration page.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/BorrowerRegister');
    }

    /**
     * Handle a new borrower registration request.
     */
    public function store(BorrowerRegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $borrower = new User;
        $borrower->name = $validated['name'];
        $borrower->username = $validated['username'];
        $borrower->password = Hash::make($validated['access_code']);
        // Role is strictly enforced server-side; borrowers cannot self-assign Admin.
        $borrower->role = User::ROLE_BORROWER;
        $borrower->save();

        return redirect()
            ->route('borrower.login')
            ->with('status', 'Account created successfully! Please sign in with your username and access code.');
    }
}
