<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Auth\RememberTokenService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminBorrowerController extends Controller
{
    public function index(Request $request): Response
    {
        $summary = DB::table('borrower_management_summary')->first();

        if ($summary === null) {
            throw new \LogicException('The borrower_management_summary view returned no rows.');
        }

        $borrowers = DB::table('borrower_management_list as borrower_list')
            ->join('users', 'users.id', '=', 'borrower_list.id')
            ->select([
                'borrower_list.id',
                'borrower_list.borrowerId',
                'borrower_list.fullName',
                'users.email',
                'borrower_list.username',
                'borrower_list.contact',
                'borrower_list.registeredDate',
                'borrower_list.activeBorrowings',
                'borrower_list.overdueBooks',
                'borrower_list.fines',
                'borrower_list.status',
            ])
            ->where('users.role', User::ROLE_BORROWER)
            ->orderBy('borrower_list.fullName')
            ->get()
            ->map(fn (object $borrower): array => [
                'userId' => (int) $borrower->id,
                'borrowerId' => $borrower->borrowerId,
                'name' => $borrower->fullName,
                'email' => $borrower->email,
                'username' => $borrower->username,
                'contactNumber' => $borrower->contact,
                'registrationDate' => $borrower->registeredDate,
                'activeBorrowings' => (int) ($borrower->activeBorrowings ?? 0),
                'overdueBooks' => (int) ($borrower->overdueBooks ?? 0),
                'outstandingFines' => (float) ($borrower->fines ?? 0),
                'status' => $borrower->status,
            ])
            ->all();

        return Inertia::render('Admin/Borrowers', [
            'summary' => [
                'total' => (int) $summary->totalBorrowers,
                'active' => (int) $summary->activeBorrowers,
                'inactive' => (int) $summary->inactiveBorrowers,
                'overdue' => (int) $summary->borrowersWithOverdueBooks,
            ],
            'borrowers' => $borrowers,
            'borrowerHistory' => Inertia::optional(fn (): array => $this->borrowingHistory($request)),
            'borrowerFines' => Inertia::optional(fn (): array => $this->fineDetails($request)),
        ]);
    }

    public function update(Request $request, User $user, NotificationService $notifications): RedirectResponse
    {
        $this->ensureBorrower($user);
        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'username' => is_string($request->input('username')) ? trim($request->input('username')) : $request->input('username'),
            'phone' => is_string($request->input('phone')) ? trim($request->input('phone')) : $request->input('phone'),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user->getKey()),
            ],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^(?=(?:.*[0-9]){7,})\+?[0-9][0-9\s().-]{5,18}[0-9]$/'],
        ]);
        $validated['name'] = trim($validated['name']);
        $validated['username'] = trim($validated['username']);
        $validated['phone'] = isset($validated['phone']) && trim($validated['phone']) !== ''
            ? trim($validated['phone'])
            : null;

        DB::transaction(function () use ($request, $user, $validated, $notifications): void {
            $borrower = User::query()
                ->where('role', User::ROLE_BORROWER)
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            $borrower->name = $validated['name'];
            $borrower->username = $validated['username'];
            $borrower->phone = $validated['phone'];
            if ($borrower->isDirty()) {
                $borrower->save();
                $notifications->send(
                    $borrower,
                    'account',
                    'Account details updated',
                    'An administrator updated your account details.',
                    'borrower-profile-updated-'.$borrower->getKey().'-'.Str::uuid(),
                );

                $this->logActivity(
                    $request,
                    'Borrower updated',
                    "Updated account details for borrower {$borrower->borrower_id}."
                );
            }
        }, 3);

        return redirect()->route('admin.borrowers', [], 303)->with('status', 'Borrower details updated.');
    }

    public function updateStatus(Request $request, User $user, NotificationService $notifications): RedirectResponse
    {
        $this->ensureBorrower($user);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ]);

        DB::transaction(function () use ($request, $user, $validated, $notifications): void {
            $borrower = User::query()
                ->where('role', User::ROLE_BORROWER)
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            $changed = $borrower->status !== $validated['status'];
            if ($changed) {
                $borrower->status = $validated['status'];
                $borrower->save();
                $notifications->send(
                    $borrower,
                    'account',
                    'Account status updated',
                    "An administrator set your account status to {$validated['status']}.",
                    'borrower-status-'.$borrower->getKey().'-'.Str::uuid(),
                );

                $this->logActivity(
                    $request,
                    $validated['status'] === 'Active' ? 'Borrower activated' : 'Borrower deactivated',
                    "Set borrower {$borrower->borrower_id} status to {$validated['status']}."
                );
            }
        }, 3);

        return redirect()->route('admin.borrowers', [], 303)->with('status', 'Borrower status updated.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function borrowingHistory(Request $request): array
    {
        $borrower = $this->detailsBorrower($request);

        return DB::table('borrower_borrowing_history')
            ->where('userId', $borrower->getKey())
            ->select(['id', 'bookTitle', 'borrowedDate', 'dueDate', 'returnedDate', 'status'])
            ->orderByDesc('borrowedDate')
            ->get()
            ->map(fn (object $record): array => [
                'id' => (int) $record->id,
                'bookTitle' => $record->bookTitle,
                'borrowedDate' => $record->borrowedDate,
                'dueDate' => $record->dueDate,
                'returnedDate' => $record->returnedDate,
                'status' => $record->status,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fineDetails(Request $request): array
    {
        $borrower = $this->detailsBorrower($request);

        return DB::table('borrower_fines_details')
            ->where('userId', $borrower->getKey())
            ->select(['id', 'bookTitle', 'amount', 'reason', 'status', 'createdAt', 'paidAt'])
            ->orderByDesc('createdAt')
            ->get()
            ->map(fn (object $record): array => [
                'id' => (int) $record->id,
                'bookTitle' => $record->bookTitle,
                'amount' => (float) $record->amount,
                'reason' => $record->reason,
                'status' => $record->status,
                'createdAt' => $record->createdAt,
                'paidAt' => $record->paidAt,
            ])
            ->all();
    }

    private function detailsBorrower(Request $request): User
    {
        return User::query()
            ->where('role', User::ROLE_BORROWER)
            ->findOrFail($request->integer('details'));
    }

    public function resetPassword(Request $request, User $user, RememberTokenService $rememberTokens): RedirectResponse
    {
        $this->ensureBorrower($user);

        $defaultPassword = 'libradeskborrower01!';

        DB::transaction(function () use ($request, $user, $rememberTokens, $defaultPassword): void {
            $user->forceFill([
                'password' => Hash::make($defaultPassword),
                'must_change_password' => true,
                'password_reset_by' => $request->user()->getAuthIdentifier(),
                'password_reset_at' => now(),
            ])->save();

            $rememberTokens->revokeAllForUser($user);

            DB::table('sessions')->where('user_id', $user->getKey())->delete();

            $this->logActivity(
                $request,
                'Borrower password reset',
                "Reset password for {$user->name} (@{$user->username})."
            );
        });

        return back(303)->with(
            'status',
            "Password reset for {$user->name}. Username: {$user->username} | Default Password: {$defaultPassword}"
        );
    }

    private function ensureBorrower(User $user): void
    {
        abort_unless($user->role === User::ROLE_BORROWER, 404);
    }

    private function logActivity(Request $request, string $action, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => $action,
            'description' => $description,
            'created_at' => now(),
        ]);
    }
}
