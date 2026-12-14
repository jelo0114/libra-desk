<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Fine;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CirculationController extends Controller
{
    public function borrowingRequests(): Response
    {
        $summary = $this->viewSummary('borrowing_requests_summary');
        $requests = DB::table('borrowing_requests_list')
            ->orderByDesc('id')
            ->get()
            ->map(fn (object $request): array => [
                'id' => (int) $request->id,
                'requestId' => $request->requestId,
                'borrowerId' => $request->borrowerId,
                'borrowerName' => $request->borrowerName,
                'username' => $request->username,
                'bookId' => (int) $request->bookId,
                'bookTitle' => $request->bookTitle,
                'requestDate' => $request->requestDate,
                'availableCopies' => (int) $request->availableCopies,
                'activeBorrowings' => (int) ($request->activeBorrowings ?? 0),
                'reservedBorrowings' => (int) ($request->reservedBorrowings ?? 0),
                'borrowingLimit' => (int) $request->borrowingLimit,
                'status' => $request->status,
                'notes' => $request->notes,
                'rejectionReason' => $request->rejectionReason,
                'releasedAt' => $request->releasedAt,
            ])
            ->all();

        return Inertia::render('Admin/BorrowingRequests', [
            'summary' => [
                'total' => (int) $summary->totalRequests,
                'pending' => (int) $summary->pendingRequests,
                'approved' => (int) $summary->approvedRequests,
                'rejected' => (int) $summary->rejectedRequests,
            ],
            'requests' => $requests,
        ]);
    }

    public function activeBorrowings(): Response
    {
        $summary = $this->viewSummary('active_borrowings_summary');
        $borrowings = DB::table('active_borrowings_list')
            ->orderBy('dueDate')
            ->get()
            ->map(fn (object $borrowing): array => [
                'id' => (int) $borrowing->id,
                'transactionId' => $borrowing->transactionId,
                'borrowerId' => $borrowing->borrowerId,
                'borrowerName' => $borrowing->borrowerName,
                'username' => $borrowing->username,
                'bookId' => (int) $borrowing->bookId,
                'bookTitle' => $borrowing->bookTitle,
                'borrowedDate' => $borrowing->borrowedDate,
                'dueDate' => $borrowing->dueDate,
                'remainingDays' => (int) $borrowing->remainingDays,
                'overdueDays' => (int) $borrowing->overdueDays,
                'status' => $borrowing->status,
            ])
            ->all();

        return Inertia::render('Admin/ActiveBorrowings', [
            'summary' => [
                'active' => (int) $summary->activeBorrowings,
                'dueToday' => (int) $summary->dueToday,
                'dueSoon' => (int) $summary->dueSoon,
                'overdue' => (int) $summary->overdue,
            ],
            'borrowings' => $borrowings,
        ]);
    }

    public function returnRequests(): Response
    {
        $returns = DB::table('return_requests_list as return_list')
            ->join('borrowings', 'borrowings.id', '=', 'return_list.borrowingId')
            ->join('books', 'books.id', '=', 'borrowings.book_id')
            ->select('return_list.*', 'books.replacement_cost as replacementCost')
            ->orderByDesc('return_list.id')
            ->get()
            ->map(fn (object $returnRequest): array => [
                'id' => (int) $returnRequest->id,
                'returnId' => $returnRequest->returnId,
                'borrowingId' => (int) $returnRequest->borrowingId,
                'borrowerName' => $returnRequest->borrowerName,
                'username' => $returnRequest->username,
                'bookTitle' => $returnRequest->bookTitle,
                'requestDate' => $returnRequest->requestDate,
                'dueDate' => $returnRequest->dueDate,
                'overdueDays' => (int) ($returnRequest->overdueDays ?? 0),
                'estimatedFine' => (float) ($returnRequest->estimatedFine ?? 0),
                'bookCondition' => $returnRequest->bookCondition,
                'conditionNotes' => $returnRequest->conditionNotes,
                'damageFee' => (float) $returnRequest->damageFee,
                'overdueFee' => (float) $returnRequest->overdueFee,
                'replacementCost' => (float) $returnRequest->replacementCost,
                'status' => $returnRequest->status,
            ])
            ->all();

        return Inertia::render('Admin/ReturnRequests', [
            'returnRequests' => $returns,
            'settings' => $this->settingsProps(),
        ]);
    }

    public function overdueBooks(): Response
    {
        $summary = $this->viewSummary('overdue_books_summary');
        $books = DB::table('overdue_books_list')
            ->orderByDesc('overdueDays')
            ->get()
            ->map(fn (object $book): array => [
                'id' => (int) $book->id,
                'transactionId' => $book->transactionId,
                'borrowerId' => $book->borrowerId,
                'borrowerName' => $book->borrowerName,
                'username' => $book->username,
                'contact' => $book->contact,
                'bookId' => (int) $book->bookId,
                'bookTitle' => $book->bookTitle,
                'borrowedDate' => $book->borrowedDate,
                'dueDate' => $book->dueDate,
                'overdueDays' => (int) $book->overdueDays,
                'status' => $book->status,
                'estimatedFine' => (float) $book->estimatedFine,
            ])
            ->all();

        return Inertia::render('Admin/OverdueBooks', [
            'summary' => [
                'total' => (int) $summary->totalOverdueBooks,
                'borrowers' => (int) $summary->affectedBorrowers,
                'estimatedFines' => (float) $summary->estimatedOverdueFines,
            ],
            'overdueBooks' => $books,
            'settings' => $this->settingsProps(),
        ]);
    }

    public function fines(): Response
    {
        $summary = $this->viewSummary('fines_management_summary');
        $fines = DB::table('fines_management_list')
            ->orderByDesc('id')
            ->get()
            ->map(fn (object $fine): array => [
                'id' => (int) $fine->id,
                'fineId' => $fine->fineId,
                'borrowerId' => $fine->borrowerId,
                'borrowerName' => $fine->borrowerName,
                'username' => $fine->username,
                'borrowingId' => (int) $fine->borrowingId,
                'bookTitle' => $fine->bookTitle,
                'fineType' => $fine->fineType ?? 'Unspecified',
                'reason' => $fine->reason,
                'overdueDays' => $fine->overdueDays === null ? null : (int) $fine->overdueDays,
                'amount' => (float) $fine->amount,
                'status' => $fine->status,
                'assessedDate' => $fine->assessedDate,
                'paidDate' => $fine->paidDate,
                'paidTo' => $fine->paidTo,
            ])
            ->all();

        return Inertia::render('Admin/Fines', [
            'summary' => [
                'total' => (float) $summary->totalAssessedFines,
                'paid' => (float) $summary->totalPaidFines,
                'unpaid' => (float) $summary->totalUnpaidFines,
            ],
            'fines' => $fines,
        ]);
    }

    public function approveRequest(Request $request, BorrowingRequest $borrowingRequest, NotificationService $notifications): RedirectResponse
    {
        DB::transaction(function () use ($request, $borrowingRequest, $notifications): void {
            $borrower = User::query()
                ->where('role', User::ROLE_BORROWER)
                ->lockForUpdate()
                ->findOrFail($borrowingRequest->borrower_id);
            $lockedRequest = BorrowingRequest::query()
                ->lockForUpdate()
                ->findOrFail($borrowingRequest->getKey());

            if ($lockedRequest->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'request' => 'Only pending requests can be approved.',
                ]);
            }

            if ($lockedRequest->borrowing()->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'A borrowing transaction already exists for this request.',
                ]);
            }

            if ($borrower->status !== 'Active') {
                throw ValidationException::withMessages([
                    'request' => 'The borrower account is inactive.',
                ]);
            }

            $book = Book::query()->lockForUpdate()->findOrFail($lockedRequest->book_id);
            $hasDuplicate = BorrowingRequest::query()
                ->where('borrower_id', $borrower->getKey())
                ->where('book_id', $book->getKey())
                ->whereKeyNot($lockedRequest->getKey())
                ->whereIn('status', ['Pending', 'Approved'])
                ->exists();

            if ($hasDuplicate || $borrower->borrowings()->whereNull('returned_date')->where('book_id', $book->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'The borrower already has an active request or borrowing for this book.',
                ]);
            }

            $settings = $this->lockedSettings();
            $activeCount = $borrower->borrowings()->whereNull('returned_date')->count();
            $reservedCount = BorrowingRequest::query()
                ->where('borrower_id', $borrower->getKey())
                ->where('status', 'Approved')
                ->count();

            if ($activeCount + $reservedCount >= (int) $settings->borrowing_limit) {
                throw ValidationException::withMessages([
                    'request' => 'The borrower has reached the current borrowing limit.',
                ]);
            }

            if ($book->available_copies < 1) {
                throw ValidationException::withMessages([
                    'request' => 'No copies of this book are currently available.',
                ]);
            }

            $book->decrement('available_copies');
            $lockedRequest->update([
                'status' => 'Approved',
                'reviewed_by' => $request->user()->getAuthIdentifier(),
                'reviewed_at' => now(),
            ]);
            $notifications->send(
                $borrower,
                'borrowing',
                'Borrowing request approved',
                "Your request for \"{$book->title}\" was approved.",
                'borrowing-request-approved-'.$lockedRequest->getKey(),
            );

            $this->logActivity(
                $request,
                'Borrowing request approved',
                "Approved request #{$lockedRequest->id} and reserved a copy of \"{$book->title}\"."
            );
        }, 3);

        return redirect()->route('admin.requests', [], 303)->with('status', 'Request approved and a copy reserved.');
    }

    public function rejectRequest(Request $request, BorrowingRequest $borrowingRequest, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $reason = trim($validated['reason']);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Please provide a rejection reason.',
            ]);
        }

        DB::transaction(function () use ($request, $borrowingRequest, $reason, $notifications): void {
            $borrower = User::query()
                ->where('role', User::ROLE_BORROWER)
                ->lockForUpdate()
                ->findOrFail($borrowingRequest->borrower_id);
            $lockedRequest = BorrowingRequest::query()
                ->lockForUpdate()
                ->findOrFail($borrowingRequest->getKey());

            if (! in_array($lockedRequest->status, ['Pending', 'Approved'], true)) {
                throw ValidationException::withMessages([
                    'request' => 'Only pending or approved reservations can be rejected.',
                ]);
            }

            if ($lockedRequest->borrowing()->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'A released borrowing cannot be rejected.',
                ]);
            }

            if ($lockedRequest->status === 'Approved') {
                $book = Book::query()->lockForUpdate()->findOrFail($lockedRequest->book_id);
                $maximumAvailable = $book->total_copies - $book->damaged_copies;

                if ($book->available_copies >= $maximumAvailable) {
                    throw ValidationException::withMessages([
                        'request' => 'The reserved copy could not be restored because inventory is already at its limit.',
                    ]);
                }

                $book->increment('available_copies');
            }

            $lockedRequest->update([
                'status' => 'Rejected',
                'rejection_reason' => $reason,
                'reviewed_by' => $request->user()->getAuthIdentifier(),
                'reviewed_at' => now(),
            ]);
            $notifications->send(
                $borrower,
                'borrowing',
                'Borrowing request rejected',
                "Your borrowing request was rejected. Reason: {$reason}",
                'borrowing-request-rejected-'.$lockedRequest->getKey(),
            );

            $this->logActivity(
                $request,
                'Borrowing request rejected',
                "Rejected request #{$lockedRequest->id}. Reason: {$reason}"
            );
        }, 3);

        return redirect()->route('admin.requests', [], 303)->with('status', 'Request rejected. The borrower will see the reason in My Requests.');
    }

    public function releaseRequest(Request $request, BorrowingRequest $borrowingRequest, NotificationService $notifications): RedirectResponse
    {
        DB::transaction(function () use ($request, $borrowingRequest, $notifications): void {
            $borrower = User::query()
                ->where('role', User::ROLE_BORROWER)
                ->lockForUpdate()
                ->findOrFail($borrowingRequest->borrower_id);
            $lockedRequest = BorrowingRequest::query()
                ->lockForUpdate()
                ->findOrFail($borrowingRequest->getKey());

            if ($lockedRequest->status !== 'Approved') {
                throw ValidationException::withMessages([
                    'request' => 'Only an approved reservation can be released.',
                ]);
            }

            if ($lockedRequest->borrowing()->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'This request already has a borrowing transaction.',
                ]);
            }

            if ($borrower->status !== 'Active') {
                throw ValidationException::withMessages([
                    'request' => 'The borrower account is inactive; the reserved copy must be cancelled or the account reactivated.',
                ]);
            }

            $book = Book::query()->lockForUpdate()->findOrFail($lockedRequest->book_id);
            $settings = $this->lockedSettings();
            $borrowing = Borrowing::query()->create([
                'request_id' => $lockedRequest->getKey(),
                'borrower_id' => $borrower->getKey(),
                'book_id' => $book->getKey(),
                'borrowed_date' => now(),
                'due_date' => today()->addDays((int) $settings->borrowing_days),
                'status' => 'Borrowed',
            ]);

            $lockedRequest->update([
                'status' => 'Released',
                'released_at' => now(),
            ]);
            $notifications->send(
                $borrower,
                'borrowing',
                'Book ready for pickup',
                "\"{$book->title}\" has been released for borrowing.",
                'borrowing-released-'.$lockedRequest->getKey(),
            );

            $this->logActivity(
                $request,
                'Book released to borrower',
                "Released \"{$book->title}\" to borrower {$borrower->borrower_id}; transaction #{$borrowing->id}."
            );
        }, 3);

        return redirect()->route('admin.requests', [], 303)->with('status', 'Book release confirmed and borrowing transaction created.');
    }

    public function confirmReturn(Request $request, ReturnRequest $returnRequest, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'book_condition' => ['required', Rule::in(['Good Condition', 'Damaged', 'Destroyed'])],
            'condition_notes' => ['nullable', 'string', 'max:255'],
            'damage_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'replacement_amount' => ['nullable', 'numeric', 'min:0.01', 'max:99999999.99'],
        ]);
        $condition = $validated['book_condition'];
        $conditionNotes = trim((string) ($validated['condition_notes'] ?? ''));

        if ($condition !== 'Good Condition' && $conditionNotes === '') {
            throw ValidationException::withMessages([
                'condition_notes' => 'Please explain the damage or destruction.',
            ]);
        }

        if ($condition === 'Damaged' && (float) ($validated['damage_fee'] ?? 0) <= 0) {
            throw ValidationException::withMessages([
                'damage_fee' => 'Enter a damage or repair fee greater than zero.',
            ]);
        }

        DB::transaction(function () use ($request, $returnRequest, $validated, $condition, $conditionNotes, $notifications): void {
            $lockedReturn = ReturnRequest::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->getKey());

            if ($lockedReturn->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'returnRequest' => 'This return request has already been processed.',
                ]);
            }

            $borrowing = Borrowing::query()
                ->lockForUpdate()
                ->findOrFail($lockedReturn->borrowing_id);

            if ($borrowing->returned_date !== null) {
                throw ValidationException::withMessages([
                    'returnRequest' => 'This borrowing transaction has already been returned.',
                ]);
            }

            $book = Book::query()->lockForUpdate()->findOrFail($borrowing->book_id);
            $settings = $this->lockedSettings();
            $dueDate = Carbon::parse($borrowing->due_date)->startOfDay();
            $overdueDays = $dueDate->lt(today()) ? (int) $dueDate->diffInDays(today()) : 0;
            $overdueFee = round($overdueDays * (float) $settings->overdue_rate, 2);
            $damageFee = match ($condition) {
                'Damaged' => (float) ($validated['damage_fee'] ?? 0),
                'Destroyed' => (float) ($validated['replacement_amount'] ?? $book->replacement_cost),
                default => 0.0,
            };

            if ($condition === 'Destroyed' && $damageFee <= 0) {
                throw ValidationException::withMessages([
                    'replacement_amount' => 'Enter a valid replacement amount because no replacement cost is configured for this book.',
                ]);
            }

            $activeOthers = Borrowing::query()
                ->where('book_id', $book->getKey())
                ->whereNull('returned_date')
                ->whereKeyNot($borrowing->getKey())
                ->count();
            $reservations = BorrowingRequest::query()
                ->where('book_id', $book->getKey())
                ->where('status', 'Approved')
                ->count();

            $inventoryAfter = match ($condition) {
                'Good Condition' => $book->available_copies + 1 + $book->damaged_copies + $activeOthers + $reservations,
                'Damaged' => $book->available_copies + $book->damaged_copies + 1 + $activeOthers + $reservations,
                'Destroyed' => $book->available_copies + $book->damaged_copies + $activeOthers + $reservations,
            };
            $totalAfter = $condition === 'Destroyed' ? $book->total_copies - 1 : $book->total_copies;

            if ($totalAfter < 0 || $inventoryAfter > $totalAfter) {
                throw ValidationException::withMessages([
                    'returnRequest' => 'The book inventory is inconsistent; this return was not processed.',
                ]);
            }

            if ($condition === 'Good Condition') {
                $book->increment('available_copies');
            } elseif ($condition === 'Damaged') {
                $book->increment('damaged_copies');
            } else {
                $book->decrement('total_copies');
                $book->increment('destroyed_copies');
            }

            $borrowing->update([
                'returned_date' => now(),
                'status' => 'Returned',
            ]);
            $lockedReturn->update([
                'status' => 'Confirmed',
                'book_condition' => $condition,
                'condition_notes' => $conditionNotes === '' ? null : $conditionNotes,
                'damage_fee' => $damageFee,
                'overdue_fee' => $overdueFee,
                'processed_by' => $request->user()->getAuthIdentifier(),
                'processed_at' => now(),
            ]);

            if ($overdueFee > 0) {
                $this->createFineUnlessAssessed(
                    $borrowing,
                    'Overdue',
                    $overdueFee,
                    $overdueDays,
                    "Overdue by {$overdueDays} days at PHP ".number_format((float) $settings->overdue_rate, 2).' per day.',
                    $notifications,
                );
            }

            if ($damageFee > 0 && $condition !== 'Good Condition') {
                $fineType = $condition === 'Destroyed' ? 'Destroyed' : 'Damaged';
                $reason = $condition === 'Destroyed'
                    ? 'Destroyed book: '.$conditionNotes
                    : 'Damaged book: '.$conditionNotes;

                $this->createFineUnlessAssessed($borrowing, $fineType, $damageFee, null, mb_substr($reason, 0, 255), $notifications);
            }

            $notifications->send(
                User::query()->findOrFail($borrowing->borrower_id),
                'returns',
                'Return confirmed',
                "Your return of \"{$book->title}\" was confirmed.",
                'return-confirmed-'.$lockedReturn->getKey(),
            );

            $this->logActivity(
                $request,
                'Return confirmed',
                "Confirmed return #{$lockedReturn->id} for \"{$book->title}\" as {$condition}; overdue fee PHP "
                    .number_format($overdueFee, 2).', condition fee PHP '.number_format($damageFee, 2).'.'
            );
        }, 3);

        return redirect()->route('admin.returns', [], 303)->with('status', 'Return confirmed, inventory updated, and applicable fines assessed.');
    }

    public function rejectReturn(Request $request, ReturnRequest $returnRequest, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $reason = trim($validated['reason']);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Please provide a reason for rejecting this return request.',
            ]);
        }

        DB::transaction(function () use ($request, $returnRequest, $reason, $notifications): void {
            $lockedReturn = ReturnRequest::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->getKey());

            if ($lockedReturn->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'returnRequest' => 'Only pending return requests can be rejected.',
                ]);
            }

            $borrowing = Borrowing::query()->lockForUpdate()->findOrFail($lockedReturn->borrowing_id);

            if ($borrowing->returned_date !== null) {
                throw ValidationException::withMessages([
                    'returnRequest' => 'This borrowing transaction has already been returned.',
                ]);
            }

            $lockedReturn->update([
                'status' => 'Rejected',
                'notes' => trim(($lockedReturn->notes ? $lockedReturn->notes."\n" : '').'Rejected by administrator: '.$reason),
                'processed_by' => $request->user()->getAuthIdentifier(),
                'processed_at' => now(),
            ]);
            $notifications->send(
                User::query()->findOrFail($borrowing->borrower_id),
                'returns',
                'Return request rejected',
                "Your return request was rejected. Reason: {$reason}",
                'return-rejected-'.$lockedReturn->getKey(),
            );

            $this->logActivity(
                $request,
                'Return request rejected',
                "Rejected return request #{$lockedReturn->id}. Reason: {$reason}"
            );
        }, 3);

        return redirect()->route('admin.returns', [], 303)->with('status', 'Return request rejected; the borrowing remains active.');
    }

    public function recordPayment(Request $request, Fine $fine, NotificationService $notifications): RedirectResponse
    {
        DB::transaction(function () use ($request, $fine, $notifications): void {
            $lockedFine = Fine::query()->lockForUpdate()->findOrFail($fine->getKey());

            if ($lockedFine->status !== 'Unpaid') {
                throw ValidationException::withMessages([
                    'fine' => 'Only unpaid fines can be marked as paid.',
                ]);
            }

            $lockedFine->update([
                'status' => 'Paid',
                'paid_at' => now(),
                'paid_to' => $request->user()->getAuthIdentifier(),
            ]);
            $notifications->send(
                User::query()->findOrFail($lockedFine->borrower_id),
                'fines',
                'Fine payment recorded',
                'Your payment of PHP '.number_format((float) $lockedFine->amount, 2).' was recorded.',
                'fine-paid-'.$lockedFine->getKey(),
            );

            $this->logActivity(
                $request,
                'Fine payment recorded',
                'Recorded payment of PHP '.number_format((float) $lockedFine->amount, 2)." for fine #{$lockedFine->id}."
            );
        }, 3);

        return redirect()->route('admin.fines', [], 303)->with('status', 'Fine payment recorded.');
    }

    public function settings(Request $request): Response
    {
        return Inertia::render('Admin/Settings', [
            'settings' => $this->settingsProps(),
            ...$this->accountSettingsProps($request->user()),
        ]);
    }

    public function borrowerSettings(Request $request): Response
    {
        return Inertia::render('Borrower/Settings', $this->accountSettingsProps($request->user()));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'borrowing_limit' => ['required', 'integer', 'min:1', 'max:100'],
            'borrowing_days' => ['required', 'integer', 'min:1', 'max:365'],
            'overdue_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $settings = $this->lockedSettings();

            $changed = (int) $settings->borrowing_limit !== (int) $validated['borrowing_limit']
                || (int) $settings->borrowing_days !== (int) $validated['borrowing_days']
                || (float) $settings->overdue_rate !== (float) $validated['overdue_rate'];

            if (! $changed) {
                return;
            }

            DB::table('circulation_settings')
                ->where('id', 1)
                ->update([
                    'borrowing_limit' => $validated['borrowing_limit'],
                    'borrowing_days' => $validated['borrowing_days'],
                    'overdue_rate' => $validated['overdue_rate'],
                    'updated_at' => now(),
                ]);

            $this->logActivity(
                $request,
                'Circulation settings updated',
                'Updated borrowing limit, borrowing period, and overdue fine rate.'
            );
        }, 3);

        return redirect()->route('admin.settings', [], 303)->with('status', 'Circulation settings updated.');
    }

    private function viewSummary(string $view): object
    {
        $summary = DB::table($view)->first();

        if ($summary === null) {
            throw new \LogicException("The {$view} view returned no rows.");
        }

        return $summary;
    }

    private function settingsProps(): array
    {
        $settings = DB::table('circulation_settings')->where('id', 1)->first();

        if ($settings === null) {
            throw new \LogicException('The circulation_settings row with id 1 is missing.');
        }

        return [
            'borrowingLimit' => (int) $settings->borrowing_limit,
            'borrowingDays' => (int) $settings->borrowing_days,
            'overdueRate' => (float) $settings->overdue_rate,
        ];
    }

    private function accountSettingsProps(User $user): array
    {
        $settings = UserSetting::query()->find($user->getKey());

        return [
            'accountSettings' => [
                'compactLayout' => (bool) ($settings?->account_preferences['compact_layout'] ?? false),
            ],
            'notificationPreferences' => array_merge([
                'borrowing' => true,
                'returns' => true,
                'reminders' => true,
                'fines' => true,
                'account' => true,
            ], $settings?->notification_preferences ?? []),
        ];
    }

    private function lockedSettings(): object
    {
        $settings = DB::table('circulation_settings')
            ->where('id', 1)
            ->lockForUpdate()
            ->first();

        if ($settings === null) {
            throw new \LogicException('The circulation_settings row with id 1 is missing.');
        }

        return $settings;
    }

    private function createFineUnlessAssessed(
        Borrowing $borrowing,
        string $fineType,
        float $amount,
        ?int $overdueDays,
        string $reason,
        NotificationService $notifications,
    ): void {
        $alreadyAssessed = Fine::query()
            ->where('borrowing_id', $borrowing->getKey())
            ->where('fine_type', $fineType)
            ->exists();

        if ($alreadyAssessed) {
            return;
        }

        $fine = Fine::query()->create([
            'borrowing_id' => $borrowing->getKey(),
            'borrower_id' => $borrowing->borrower_id,
            'fine_type' => $fineType,
            'amount' => $amount,
            'reason' => $reason,
            'overdue_days' => $overdueDays,
            'status' => 'Unpaid',
        ]);
        $notifications->send(
            User::query()->findOrFail($borrowing->borrower_id),
            'fines',
            'Fine assessed',
            'A fine of PHP '.number_format($amount, 2).' was assessed. '.$reason,
            'fine-assessed-'.$fine->getKey(),
        );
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
