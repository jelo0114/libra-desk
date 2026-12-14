<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\BorrowerRegisterRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\SystemSetting;
use App\Services\NotificationService;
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
        abort_unless(SystemSetting::query()->find(1)?->allow_borrower_registration ?? true, 403, 'Borrower registration is currently disabled.');

        return Inertia::render('Auth/BorrowerRegister');
    }

    /**
     * Handle a new borrower registration request.
     */
    public function store(BorrowerRegisterRequest $request, NotificationService $notifications): RedirectResponse
    {
        abort_unless(SystemSetting::query()->find(1)?->allow_borrower_registration ?? true, 403, 'Borrower registration is currently disabled.');

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $notifications): void {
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
            $borrower->status = SystemSetting::query()->find(1)?->default_borrower_status ?? 'Active';
            $borrower->save();
            ActivityLog::query()->create([
                'user_id' => $borrower->getKey(),
                'action' => 'Borrower account registered',
                'description' => "Created borrower account {$borrower->borrower_id}.",
                'created_at' => now(),
            ]);
            $notifications->sendToAdmins(
                'new_borrower_registration',
                'New borrower registration',
                "{$borrower->name} registered as borrower {$borrower->borrower_id}.",
                'borrower-registered-'.$borrower->getKey(),
            );
        }, 3);

        return redirect()
            ->route('login')
            ->with('status', 'Account created successfully! Please sign in with your username and access code.');
    }
}
