<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\BorrowerRegisterRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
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

        DB::transaction(function () use ($validated): void {
            DB::table('users')->orderBy('id')->lockForUpdate()->first();

            $year = now()->format('Y');
            $prefix = "LD-{$year}-";
            $latestBorrowerId = DB::table('users')
                ->where('role', User::ROLE_BORROWER)
                ->where('borrower_id', 'like', $prefix.'%')
                ->orderByDesc('borrower_id')
                ->value('borrower_id');

            $sequence = 1;
            if (is_string($latestBorrowerId)
                && preg_match('/^LD-\d{4}-(\d+)$/', $latestBorrowerId, $matches) === 1) {
                $sequence = (int) $matches[1] + 1;
            }

            do {
                $borrowerId = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
                $sequence++;
            } while (DB::table('users')->where('borrower_id', $borrowerId)->exists());

            $borrower = new User;
            $borrower->name = $validated['name'];
            $borrower->username = $validated['username'];
            $borrower->password = Hash::make($validated['access_code']);
            $borrower->role = User::ROLE_BORROWER;
            $borrower->borrower_id = $borrowerId;
            $borrower->status = 'Active';
            $borrower->save();
            ActivityLog::query()->create([
                'user_id' => $borrower->getKey(),
                'action' => 'Borrower account registered',
                'description' => "Created borrower account {$borrower->borrower_id}.",
                'created_at' => now(),
            ]);
        }, 3);

        return redirect()
            ->route('borrower.login')
            ->with('status', 'Account created successfully! Please sign in with your username and access code.');
    }
}
