<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Fine;
use App\Models\User;
use App\Services\Auth\RememberTokenService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountDeletionService
{
    /**
     * @return array{
     *     canDelete: bool,
     *     unreturnedBooks: list<array{title: string, dueDate: ?string}>,
     *     unpaidFineCount: int,
     *     unpaidFineAmount: string
     * }
     */
    public function assessment(User $borrower): array
    {
        return $this->buildAssessment($borrower);
    }

    public function delete(
        User $borrower,
        User $actor,
        RememberTokenService $rememberTokens,
        ?string $currentPassword = null,
    ): void {
        DB::transaction(function () use ($borrower, $actor, $rememberTokens, $currentPassword): void {
            $lockedBorrower = User::query()
                ->where('role', User::ROLE_BORROWER)
                ->lockForUpdate()
                ->findOrFail($borrower->getKey());

            if ($currentPassword !== null && ! Hash::check($currentPassword, $lockedBorrower->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'The current password is incorrect.',
                ]);
            }

            $assessment = $this->buildAssessment($lockedBorrower, true);
            if (! $assessment['canDelete']) {
                throw ValidationException::withMessages([
                    'deletion' => $this->blockerMessage($assessment, $actor->isBorrower()),
                ]);
            }

            $requests = BorrowingRequest::query()
                ->where('borrower_id', $lockedBorrower->getKey())
                ->whereIn('status', ['Pending', 'Approved'])
                ->lockForUpdate()
                ->get();

            $approvedByBook = $requests
                ->where('status', 'Approved')
                ->groupBy('book_id');

            foreach ($approvedByBook->keys()->sort()->values() as $bookId) {
                $book = Book::query()->lockForUpdate()->findOrFail($bookId);
                $book->increment('available_copies', $approvedByBook->get($bookId)->count());
            }

            foreach ($requests as $request) {
                $request->status = 'Cancelled';
                $request->rejection_reason = 'Borrower account deleted.';
                $request->reviewed_by = $actor->getKey();
                $request->reviewed_at = now();
                $request->save();
            }

            $rememberTokens->revokeAllForUser($lockedBorrower);
            $lockedBorrower->forceFill(['remember_token' => Str::random(60)])->save();

            if (config('session.driver') === 'database'
                && Schema::hasTable(config('session.table', 'sessions'))) {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $lockedBorrower->getKey())
                    ->delete();
            }

            ActivityLog::query()->create([
                'user_id' => $actor->getKey(),
                'action' => 'Borrower account deleted',
                'description' => sprintf(
                    'Deleted borrower account #%d (%s, @%s).',
                    $lockedBorrower->getKey(),
                    $lockedBorrower->name,
                    $lockedBorrower->username,
                ),
                'metadata' => [
                    'category' => 'Account Security',
                    'borrower_id' => $lockedBorrower->getKey(),
                    'borrower_name' => $lockedBorrower->name,
                    'borrower_username' => $lockedBorrower->username,
                    'deleted_by_id' => $actor->getKey(),
                    'deleted_by_name' => $actor->name,
                    'deleted_by_username' => $actor->username,
                    'deleted_by_role' => $actor->role,
                    'cancelled_requests' => $requests->count(),
                ],
                'created_at' => now(),
            ]);

            $lockedBorrower->delete();
        }, 3);
    }

    /**
     * @return array{
     *     canDelete: bool,
     *     unreturnedBooks: list<array{title: string, dueDate: ?string}>,
     *     unpaidFineCount: int,
     *     unpaidFineAmount: string
     * }
     */
    private function buildAssessment(User $borrower, bool $lockForUpdate = false): array
    {
        $borrowings = Borrowing::query()
            ->where('borrower_id', $borrower->getKey())
            ->whereNull('returned_date')
            ->with('book:id,title')
            ->orderBy('due_date');

        $fines = Fine::query()
            ->where('borrower_id', $borrower->getKey())
            ->where('status', 'Unpaid');

        if ($lockForUpdate) {
            $borrowings->lockForUpdate();
            $fines->lockForUpdate();
        }

        $unreturnedBooks = $borrowings->get()
            ->map(fn (Borrowing $borrowing): array => [
                'title' => $borrowing->book?->title ?? 'Unknown book',
                'dueDate' => $borrowing->due_date?->format('M j, Y'),
            ])
            ->values()
            ->all();

        $unpaidFines = $fines->get(['id', 'amount']);
        $fineAmount = $unpaidFines->sum(fn (Fine $fine): float => (float) $fine->amount);

        return [
            'canDelete' => $unreturnedBooks === [] && $unpaidFines->isEmpty(),
            'unreturnedBooks' => $unreturnedBooks,
            'unpaidFineCount' => $unpaidFines->count(),
            'unpaidFineAmount' => number_format($fineAmount, 2, '.', ''),
        ];
    }

    /**
     * @param array{
     *     canDelete: bool,
     *     unreturnedBooks: list<array{title: string, dueDate: ?string}>,
     *     unpaidFineCount: int,
     *     unpaidFineAmount: string
     * } $assessment
     */
    private function blockerMessage(array $assessment, bool $selfDelete): string
    {
        $messages = [];

        if ($assessment['unreturnedBooks'] !== []) {
            $books = collect($assessment['unreturnedBooks'])
                ->map(fn (array $book): string => sprintf(
                    '"%s" (due %s)',
                    $book['title'],
                    $book['dueDate'] ?? 'date not recorded',
                ))
                ->implode(', ');
            $messages[] = $selfDelete
                ? "You can't delete your account because you still have unreturned books: {$books}."
                : "This account can't be deleted because the borrower has unreturned books: {$books}.";
        }

        if ($assessment['unpaidFineCount'] > 0) {
            $amount = 'PHP '.number_format((float) $assessment['unpaidFineAmount'], 2);
            $messages[] = $selfDelete
                ? "You can't delete your account because you have unpaid fines totalling {$amount}."
                : "This account can't be deleted because the borrower has unpaid fines totalling {$amount}.";
        }

        return implode(' ', $messages);
    }
}
