<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\Auth\RememberTokenService;
use App\Services\NotificationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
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
    private const DEFAULT_BORROWER_PASSWORD = 'libradeskborrower01!';

    public function index(Request $request): Response
    {
        $summary = [
            'total' => User::query()->where('role', User::ROLE_BORROWER)->count(),
            'active' => User::query()->where('role', User::ROLE_BORROWER)->where('status', 'Active')->count(),
            'inactive' => User::query()->where('role', User::ROLE_BORROWER)->where('status', 'Inactive')->count(),
            'overdue' => DB::table('borrowings')
                ->join('users', 'users.id', '=', 'borrowings.borrower_id')
                ->where('users.role', User::ROLE_BORROWER)
                ->whereNull('users.deleted_at')
                ->whereNull('borrowings.returned_date')
                ->whereDate('borrowings.due_date', '<', today()->toDateString())
                ->distinct()
                ->count('borrowings.borrower_id'),
        ];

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
            ->whereNull('users.deleted_at')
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
            'summary' => $summary,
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

        $resetUsername = null;

        try {
            DB::transaction(function () use ($request, $user, $rememberTokens, &$resetUsername): void {
                $borrower = User::query()
                    ->where('role', User::ROLE_BORROWER)
                    ->lockForUpdate()
                    ->findOrFail($user->getKey());
                $resetUsername = $borrower->username;

                $borrower->forceFill([
                    'password' => Hash::make(self::DEFAULT_BORROWER_PASSWORD),
                    'must_change_password' => true,
                    'password_reset_by' => $request->user()->getAuthIdentifier(),
                    'password_reset_at' => now(),
                ])->save();

                $rememberTokens->revokeAllForUser($borrower);

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))
                        ->table(config('session.table', 'sessions'))
                        ->where('user_id', $borrower->getKey())
                        ->delete();
                }

                $this->logActivity(
                    $request,
                    'Borrower password reset',
                    "Reset password for borrower {$borrower->name} (@{$borrower->username}, ID {$borrower->getKey()})."
                );
            });
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->back(303)->withErrors([
                'resetPassword' => 'Unable to reset the borrower password. No changes were made.',
            ]);
        }

        return redirect()->back(303)->with([
            'status' => 'Password reset successful.',
            'passwordReset' => [
                'username' => $resetUsername,
                'defaultPassword' => self::DEFAULT_BORROWER_PASSWORD,
            ],
        ]);
    }

    public function deletionEligibility(User $user, AccountDeletionService $deletion): JsonResponse
    {
        $this->ensureBorrower($user);

        return response()->json($deletion->assessment($user));
    }

    public function destroy(
        Request $request,
        User $user,
        AccountDeletionService $deletion,
        RememberTokenService $rememberTokens,
    ): RedirectResponse {
        $this->ensureBorrower($user);
        abort_unless($request->user()->isAdmin(), 403);

        $deletion->delete($user, $request->user(), $rememberTokens);

        return redirect()->route('admin.borrowers', [], 303)
            ->with('status', "Borrower account {$user->name} (@{$user->username}) deleted.");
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
