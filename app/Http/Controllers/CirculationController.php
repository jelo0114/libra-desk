<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\FineSetting;
use App\Models\ReturnRequest;
use App\Models\ReturnRequestImage;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\AccountDeletionService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CirculationController extends Controller
{
    public function borrowingRequests(): Response
    {
        $summary = $this->viewSummary('borrowing_requests_summary');
        $requests = DB::table('borrowing_requests_list')
            ->select([
                'id', 'requestId', 'borrowerId', 'borrowerName', 'username', 'bookId', 'bookTitle',
                'requestDate', 'availableCopies', 'activeBorrowings', 'reservedBorrowings',
                'borrowingLimit', 'status', 'notes', 'rejectionReason', 'releasedAt',
            ])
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
            ->select([
                'id', 'transactionId', 'borrowerId', 'borrowerName', 'username', 'bookId', 'bookTitle',
                'borrowedDate', 'dueDate', 'remainingDays', 'overdueDays', 'status',
            ])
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
        $settings = $this->settingsProps();
        $returnRows = DB::table('return_requests_list as return_list')
            ->join('borrowings', 'borrowings.id', '=', 'return_list.borrowingId')
            ->join('books', 'books.id', '=', 'borrowings.book_id')
            ->select([
                'return_list.id',
                'return_list.returnId',
                'return_list.borrowingId',
                'return_list.borrowerName',
                'return_list.username',
                'return_list.bookTitle',
                'return_list.requestDate',
                'return_list.dueDate',
                'return_list.overdueDays',
                'return_list.bookCondition',
                'return_list.conditionNotes',
                'return_list.damageFee',
                'return_list.overdueFee',
                'return_list.status',
                'books.isbn as isbn',
                'books.replacement_cost as replacementCost',
            ])
            ->orderByDesc('return_list.id')
            ->get();
        $imagesByReturn = ReturnRequestImage::query()
            ->with('uploader:id,name,role')
            ->whereIn('return_request_id', $returnRows->pluck('id'))
            ->get(['id', 'return_request_id', 'uploaded_by'])
            ->groupBy('return_request_id');
        $returns = $returnRows
            ->map(function (object $returnRequest) use ($settings, $imagesByReturn): array {
                $overdueDays = (int) ($returnRequest->overdueDays ?? 0);

                return [
                    'id' => (int) $returnRequest->id,
                    'returnId' => $returnRequest->returnId,
                    'borrowingId' => (int) $returnRequest->borrowingId,
                    'borrowerName' => $returnRequest->borrowerName,
                    'username' => $returnRequest->username,
                    'bookTitle' => $returnRequest->bookTitle,
                    'isbn' => $returnRequest->isbn,
                    'requestDate' => $returnRequest->requestDate,
                    'dueDate' => $returnRequest->dueDate,
                    'overdueDays' => $overdueDays,
                    'estimatedFine' => round($overdueDays * $settings['overdueRate'], 2),
                    'bookCondition' => $returnRequest->bookCondition,
                    'conditionNotes' => $returnRequest->conditionNotes,
                    'damageFee' => (float) $returnRequest->damageFee,
                    'overdueFee' => (float) $returnRequest->overdueFee,
                    'replacementCost' => (float) $returnRequest->replacementCost,
                    'status' => $returnRequest->status,
                    'evidenceImages' => ($imagesByReturn->get((int) $returnRequest->id) ?? collect())
                        ->map(fn (ReturnRequestImage $image): array => [
                            'id' => (int) $image->getKey(),
                            'url' => route('admin.returns.evidence', $image->getKey()),
                            'uploadedByName' => $image->uploader?->name,
                            'uploadedByRole' => $image->uploader?->role,
                        ])
                        ->all(),
                ];
            })
            ->all();

        return Inertia::render('Admin/ReturnRequests', [
            'returnRequests' => $returns,
            'settings' => $settings,
        ]);
    }

    public function overdueBooks(): Response
    {
        $summary = $this->viewSummary('overdue_books_summary');
        $books = DB::table('overdue_books_list')
            ->select([
                'id', 'transactionId', 'borrowerId', 'borrowerName', 'username', 'contact', 'bookId',
                'bookTitle', 'borrowedDate', 'dueDate', 'overdueDays', 'status', 'estimatedFine',
            ])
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
        $fines = Fine::query()
            ->select([
                'id', 'borrower_id', 'borrowing_id', 'fine_type', 'reason', 'overdue_days',
                'amount', 'status', 'created_at', 'paid_at', 'paid_to', 'receipt_number',
            ])
            ->addSelect([
                'latest_payment_id' => FinePayment::query()
                    ->select('id')
                    ->whereColumn('fine_id', 'fines.id')
                    ->latest('submitted_at')
                    ->latest('id')
                    ->limit(1),
            ])
            ->with(['borrower:id,name,username,borrower_id', 'borrowing.book:id,title,isbn', 'paidToUser:id,name'])
            ->latest('created_at')
            ->get();
        $latestPaymentIds = $fines->pluck('latest_payment_id')->filter();
        $latestPayments = $latestPaymentIds->isEmpty()
            ? collect()
            : FinePayment::query()
                ->whereIn('id', $latestPaymentIds)
                ->get([
                    'id', 'payment_method', 'status', 'reference_number',
                    'submitted_at', 'verified_at', 'rejection_reason', 'proof_path',
                ])
                ->keyBy('id');
        $fines = $fines
            ->map(function (Fine $fine) use ($latestPayments): array {
                $assessedAt = $fine->created_at?->timezone('Asia/Manila');
                $paidAt = $fine->paid_at?->timezone('Asia/Manila');
                $latestPayment = $latestPayments->get($fine->latest_payment_id);

                return [
                    'id' => (int) $fine->getKey(),
                    'fineId' => 'FINE-'.$fine->getKey(),
                    'borrowerId' => $fine->borrower?->borrower_id,
                    'borrowerName' => $fine->borrower?->name ?? 'Unknown',
                    'username' => $fine->borrower?->username ?? 'Unknown',
                    'borrowingId' => (int) $fine->borrowing_id,
                    'bookTitle' => $fine->borrowing?->book?->title ?? 'Unknown',
                    'isbn' => $fine->borrowing?->book?->isbn,
                    'fineType' => $fine->fine_type ?? 'Unspecified',
                    'reason' => $fine->reason ?? ucfirst($fine->fine_type ?? 'Fine'),
                    'overdueDays' => $fine->overdue_days,
                    'amount' => (float) $fine->amount,
                    'status' => $fine->status,
                    'assessedDate' => $assessedAt?->format('Y-m-d'),
                    'assessedTime' => $assessedAt?->format('H:i:s'),
                    'paidDate' => $paidAt?->format('Y-m-d'),
                    'paidTime' => $paidAt?->format('H:i:s'),
                    'paidTo' => $fine->paid_to,
                    'receiptNumber' => $fine->receipt_number,
                    'receivedBy' => $fine->paidToUser?->name ?? 'Administrator',
                    'latestPayment' => $latestPayment ? [
                        'id' => (int) $latestPayment->id,
                        'method' => $latestPayment->payment_method,
                        'status' => $latestPayment->status,
                        'referenceNumber' => $latestPayment->reference_number,
                        'submittedAt' => $latestPayment->submitted_at?->timezone('Asia/Manila')->format('Y-m-d h:i A'),
                        'verifiedAt' => $latestPayment->verified_at?->timezone('Asia/Manila')->format('Y-m-d h:i A'),
                        'rejectionReason' => $latestPayment->rejection_reason,
                        'proofUrl' => $latestPayment->proof_path ? route('admin.fines.proof', $latestPayment->getKey()) : null,
                    ] : null,
                ];
            })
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
            $settings = $this->lockedSettings();
            if ($settings->block_unpaid_fines && Fine::query()
                ->where('borrower_id', $borrower->getKey())
                ->where('status', 'Unpaid')
                ->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'The borrower has unpaid fines and cannot borrow under the current policy.',
                ]);
            }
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
            $notifications->notifyLowInventory($book->refresh(), 'low-inventory-borrowing-'.$book->getKey().'-'.$lockedRequest->getKey());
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
            if ($settings->block_unpaid_fines && Fine::query()
                ->where('borrower_id', $borrower->getKey())
                ->where('status', 'Unpaid')
                ->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'The borrower has unpaid fines and cannot receive a book under the current policy.',
                ]);
            }
            $borrowing = Borrowing::query()->create([
                'request_id' => $lockedRequest->getKey(),
                'borrower_id' => $borrower->getKey(),
                'book_id' => $book->getKey(),
                'borrowed_date' => now(),
                'due_date' => $this->dueDate($settings),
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
        $condition = $request->input('book_condition');
        $validated = $request->validate([
            'book_condition' => ['required', Rule::in(['Good Condition', 'Damaged', 'Destroyed', 'Lost'])],
            'condition_notes' => ['nullable', 'string', 'max:255'],
            'evidence' => [
                'nullable',
                'array',
                Rule::requiredIf(fn (): bool => $condition === 'Damaged'),
                'max:5',
            ],
            'evidence.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'overdue_fine_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'condition_fine_amount' => [
                Rule::requiredIf(fn (): bool => $condition !== 'Good Condition'),
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99',
            ],
            'fine_override_reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $condition = $validated['book_condition'];
        $conditionNotes = trim((string) ($validated['condition_notes'] ?? ''));

        if ($condition !== 'Good Condition' && $conditionNotes === '') {
            throw ValidationException::withMessages([
                'condition_notes' => 'Please explain the damage or destruction.',
            ]);
        }
        if ($condition === 'Damaged' && count($request->file('evidence', []) ?? []) === 0) {
            throw ValidationException::withMessages([
                'evidence' => 'Attach at least one damage image before confirming this return.',
            ]);
        }

        $evidencePaths = [];

        try {
            foreach ($request->file('evidence', []) as $file) {
                $path = $file->store('return-evidence', 'local');
                if (! is_string($path) || $path === '') {
                    throw ValidationException::withMessages([
                        'evidence' => 'An image could not be uploaded. Please try again.',
                    ]);
                }
                $evidencePaths[] = $path;
            }

            DB::transaction(function () use ($request, $returnRequest, $validated, $condition, $conditionNotes, $notifications, $evidencePaths): void {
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
                $today = Carbon::today('Asia/Manila');
                $dueDate = Carbon::parse($borrowing->due_date, 'Asia/Manila')->startOfDay();
                $overdueDays = $dueDate->lt($today) ? (int) $dueDate->diffInDays($today) : 0;
                $calculatedOverdueFee = round($overdueDays * (float) $settings->overdue_rate, 2);
                $finePolicy = FineSetting::query()->findOrFail(1);
                $calculatedConditionFee = match ($condition) {
                    'Damaged' => (float) $finePolicy->damaged_book_fine,
                    'Destroyed' => $finePolicy->use_replacement_cost_for_destroyed
                        ? (float) $book->replacement_cost
                        : (float) $finePolicy->destroyed_book_fine,
                    'Lost' => $finePolicy->use_replacement_cost_for_lost
                        ? (float) $book->replacement_cost
                        : (float) $finePolicy->lost_book_fine,
                    default => 0.0,
                };
                $conditionFineType = match ($condition) {
                    'Damaged' => 'Damaged',
                    'Destroyed' => 'Destroyed',
                    'Lost' => 'Lost',
                    default => null,
                };
                $overdueFee = round((float) $validated['overdue_fine_amount'], 2);
                $damageFee = round((float) ($validated['condition_fine_amount'] ?? 0), 2);

                if (in_array($condition, ['Destroyed', 'Lost'], true)
                    && (($condition === 'Destroyed' && $finePolicy->use_replacement_cost_for_destroyed)
                        || ($condition === 'Lost' && $finePolicy->use_replacement_cost_for_lost))
                    && (float) $book->replacement_cost <= 0) {
                    throw ValidationException::withMessages([
                        'returnRequest' => 'Set a replacement cost for this book or disable replacement-cost fines in Fine Policy.',
                    ]);
                }

                if ($condition === 'Good Condition' && $damageFee !== 0.0) {
                    throw ValidationException::withMessages([
                        'condition_fine_amount' => 'A good-condition return cannot include a condition fine.',
                    ]);
                }

                $overdueFineAdjusted = (int) round($overdueFee * 100) !== (int) round($calculatedOverdueFee * 100);
                $conditionFineAdjusted = $condition !== 'Good Condition'
                    && (int) round($damageFee * 100) !== (int) round($calculatedConditionFee * 100);
                $fineOverrideReason = trim((string) ($validated['fine_override_reason'] ?? ''));

                if (($overdueFineAdjusted || $conditionFineAdjusted) && $fineOverrideReason === '') {
                    throw ValidationException::withMessages([
                        'fine_override_reason' => 'Provide a reason for adjusting a fine from the calculated policy amount.',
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
                    'Lost' => $book->available_copies + $book->damaged_copies + $activeOthers + $reservations,
                };
                $totalAfter = in_array($condition, ['Destroyed', 'Lost'], true) ? $book->total_copies - 1 : $book->total_copies;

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
                    $book->increment($condition === 'Lost' ? 'lost_copies' : 'destroyed_copies');
                }

                $borrowing->update([
                    'returned_date' => now('Asia/Manila'),
                    'status' => 'Returned',
                ]);
                $lockedReturn->update([
                    'status' => 'Confirmed',
                    'book_condition' => $condition,
                    'condition_notes' => $conditionNotes === '' ? null : $conditionNotes,
                    'damage_fee' => $damageFee,
                    'overdue_fee' => $overdueFee,
                    'processed_by' => $request->user()->getAuthIdentifier(),
                    'processed_at' => now('Asia/Manila'),
                ]);
                foreach ($evidencePaths as $path) {
                    ReturnRequestImage::query()->create([
                        'return_request_id' => $lockedReturn->getKey(),
                        'file_path' => $path,
                        'uploaded_by' => $request->user()->getAuthIdentifier(),
                    ]);
                }

                $overdueReason = "Overdue by {$overdueDays} days at PHP ".number_format((float) $settings->overdue_rate, 2).' per day.';
                if ($overdueFineAdjusted) {
                    $overdueReason .= ' Adjusted from PHP '.number_format($calculatedOverdueFee, 2)
                        .' to PHP '.number_format($overdueFee, 2).'. Reason: '.$fineOverrideReason;
                }

                $this->createFineUnlessAssessed(
                    $borrowing,
                    'Overdue',
                    $overdueFee,
                    $overdueDays,
                    mb_substr($overdueReason, 0, 255),
                    $notifications,
                );

                if ($conditionFineType !== null) {
                    $reason = ucfirst(strtolower($condition)).' book: '.$conditionNotes;
                    if ($conditionFineAdjusted) {
                        $reason .= ' Fine adjusted from PHP '.number_format($calculatedConditionFee, 2)
                            .' to PHP '.number_format($damageFee, 2).'. Reason: '.$fineOverrideReason;
                    }

                    $this->createFineUnlessAssessed($borrowing, $conditionFineType, $damageFee, null, mb_substr($reason, 0, 255), $notifications);
                }
                if ($condition !== 'Good Condition') {
                    $notifications->sendToAdmins(
                        strtolower($condition).'_book_alerts',
                        ucfirst(strtolower($condition)).' book reported',
                        "\"{$book->title}\" was recorded as {$condition} for borrower {$borrowing->borrower->name}.",
                        'book-condition-'.$condition.'-'.$lockedReturn->getKey(),
                    );
                }

                $notifications->send(
                    User::query()->findOrFail($borrowing->borrower_id),
                    'returns',
                    'Return confirmed',
                    "Your return of \"{$book->title}\" was confirmed.",
                    'return-confirmed-'.$lockedReturn->getKey(),
                );

                $fineAssessments = [
                    'Overdue' => [
                        'policy_calculated_amount' => $calculatedOverdueFee,
                        'assessed_amount' => $overdueFee,
                        'adjusted' => $overdueFineAdjusted,
                    ],
                ];
                if ($conditionFineType !== null) {
                    $fineAssessments[$conditionFineType] = [
                        'policy_calculated_amount' => $calculatedConditionFee,
                        'assessed_amount' => $damageFee,
                        'adjusted' => $conditionFineAdjusted,
                    ];
                }

                $this->logActivity(
                    $request,
                    'Return confirmed',
                    "Confirmed return #{$lockedReturn->id} for \"{$book->title}\" as {$condition}; overdue fine PHP "
                        .number_format($calculatedOverdueFee, 2).' calculated / PHP '.number_format($overdueFee, 2)
                        .' assessed; condition fine PHP '.number_format($calculatedConditionFee, 2).' calculated / PHP '
                        .number_format($damageFee, 2).' assessed; total PHP '.number_format($overdueFee + $damageFee, 2).'.',
                    [
                        'return_request_id' => $lockedReturn->getKey(),
                        'borrowing_id' => $borrowing->getKey(),
                        'book_id' => $book->getKey(),
                        'book_title' => $book->title,
                        'isbn' => $book->isbn,
                        'assessed_by' => $request->user()->getAuthIdentifier(),
                        'fine_assessments' => $fineAssessments,
                        'fine_override_reason' => $fineOverrideReason === '' ? null : $fineOverrideReason,
                    ],
                );
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($evidencePaths);
            throw $exception;
        }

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

    public function verifyFinePayment(Request $request, Fine $fine, NotificationService $notifications): RedirectResponse
    {
        $admin = $request->user();
        if (! $admin->isAdmin()) {
            abort(403);
        }

        DB::transaction(function () use ($request, $fine, $admin, $notifications): void {
            $lockedFine = Fine::query()->lockForUpdate()->findOrFail($fine->getKey());
            $payment = FinePayment::query()
                ->where('fine_id', $lockedFine->getKey())
                ->where('status', 'Pending Verification')
                ->lockForUpdate()
                ->latest('submitted_at')
                ->firstOrFail();

            $payment->update([
                'status' => 'Paid',
                'verified_at' => now(),
                'verified_by' => $admin->getKey(),
                'rejection_reason' => null,
            ]);
            $lockedFine->update([
                'status' => 'Paid',
                'paid_at' => now(),
                'paid_to' => $admin->getKey(),
            ]);

            $borrower = User::query()->findOrFail($lockedFine->borrower_id);
            $notifications->send(
                $borrower,
                'fines',
                'Fine payment verified',
                'Your payment of PHP '.number_format((float) $lockedFine->amount, 2).' for Fine #'.$lockedFine->getKey().' has been verified.',
                'fine-payment-verified-'.$payment->getKey(),
            );
            $this->logActivity(
                $request,
                'Fine payment verified',
                'Verified '.$payment->payment_method.' payment #'.$payment->getKey().' for fine #'.$lockedFine->getKey().'.',
                ['category' => 'Fine Payment']
            );
        }, 3);

        return redirect()->route('admin.fines', [], 303)->with('status', 'Payment verified and fine marked as paid.');
    }

    public function rejectFinePayment(Request $request, Fine $fine, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);
        $admin = $request->user();
        if (! $admin->isAdmin()) {
            abort(403);
        }

        DB::transaction(function () use ($request, $fine, $validated, $admin, $notifications): void {
            $lockedFine = Fine::query()->lockForUpdate()->findOrFail($fine->getKey());
            $payment = FinePayment::query()
                ->where('fine_id', $lockedFine->getKey())
                ->where('status', 'Pending Verification')
                ->lockForUpdate()
                ->latest('submitted_at')
                ->firstOrFail();

            $payment->update([
                'status' => 'Rejected',
                'rejection_reason' => trim($validated['rejection_reason']),
                'verified_at' => now(),
                'verified_by' => $admin->getKey(),
            ]);
            $lockedFine->update(['status' => 'Rejected']);

            $borrower = User::query()->findOrFail($lockedFine->borrower_id);
            $notifications->send(
                $borrower,
                'fines',
                'Fine payment rejected',
                'Your payment for Fine #'.$lockedFine->getKey().' was rejected. Reason: '.$payment->rejection_reason,
                'fine-payment-rejected-'.$payment->getKey(),
            );
            $this->logActivity(
                $request,
                'Fine payment rejected',
                'Rejected payment #'.$payment->getKey().' for fine #'.$lockedFine->getKey().'. Reason: '.$payment->rejection_reason,
                ['category' => 'Fine Payment']
            );
        }, 3);

        return redirect()->route('admin.fines', [], 303)->with('status', 'Payment rejected and the borrower notified.');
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

            $receiptNumber = $lockedFine->receipt_number
                ?: 'RCP-'.now('Asia/Manila')->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

            $lockedFine->update([
                'status' => 'Paid',
                'paid_at' => now(),
                'paid_to' => $request->user()->getAuthIdentifier(),
                'receipt_number' => $receiptNumber,
            ]);
            $notifications->send(
                User::query()->findOrFail($lockedFine->borrower_id),
                'fines',
                'Fine payment recorded',
                'Your payment of PHP '.number_format((float) $lockedFine->amount, 2).' was recorded.',
                'fine-paid-'.$lockedFine->getKey(),
            );
            $notifications->sendToAdmins(
                'fine_payment_updates',
                'Fine payment recorded',
                'Payment recorded for fine #'.$lockedFine->getKey().'.',
                'admin-fine-paid-'.$lockedFine->getKey(),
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

    public function borrowerSettings(Request $request, AccountDeletionService $deletion): Response
    {
        return Inertia::render('Borrower/Settings', [
            ...$this->accountSettingsProps($request->user(), $request),
            'deletionAssessment' => $deletion->assessment($request->user()),
        ]);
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
            'fineSettings' => FineSetting::query()->findOrFail(1)->toArray(),
        ];
    }

    private function dueDate(object $settings): Carbon
    {
        $dueDate = today();
        $workingDays = 0;

        while ($workingDays < (int) $settings->borrowing_days) {
            $dueDate->addDay();
            if (! $settings->exclude_weekends || ! $dueDate->isWeekend()) {
                $workingDays++;
            }
        }

        return $dueDate;
    }

    private function accountSettingsProps(User $user, ?Request $request = null): array
    {
        $settings = UserSetting::query()->find($user->getKey());
        $accountPreferences = $settings?->effectiveAccountPreferences()
            ?? UserSetting::DEFAULT_ACCOUNT_PREFERENCES;
        $activeSessions = [];

        if (config('session.driver') === 'database'
            && Schema::hasTable(config('session.table', 'sessions'))) {
            $activeSessions = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->orderByDesc('last_activity')
                ->limit(20)
                ->get(['user_agent', 'ip_address', 'last_activity', 'id'])
                ->map(fn (object $session): array => [
                    'device' => mb_substr((string) ($session->user_agent ?? 'Unknown device'), 0, 140),
                    'ipAddress' => $session->ip_address ?: 'Unknown',
                    'lastActive' => Carbon::createFromTimestamp((int) $session->last_activity, 'Asia/Manila')->format('m/d/Y h:i:s A'),
                    'current' => $request !== null && hash_equals($request->session()->getId(), (string) $session->id),
                ])
                ->all();
        }

        return [
            'displayName' => $user->name,
            'accountSettings' => [
                'compactLayout' => (bool) $accountPreferences['compact_layout'],
                'language' => $accountPreferences['language'],
                'dateFormat' => $accountPreferences['date_format'],
                'timeFormat' => $accountPreferences['time_format'],
            ],
            'notificationPreferences' => $settings?->effectiveNotificationPreferences()
                ?? UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
            'activeSessions' => $activeSessions,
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
        $existingFine = Fine::query()
            ->where('borrowing_id', $borrowing->getKey())
            ->where('fine_type', $fineType)
            ->lockForUpdate()
            ->first();

        if ($existingFine !== null) {
            $sameAmount = (int) round((float) $existingFine->amount * 100) === (int) round($amount * 100);

            if ($existingFine->status !== 'Unpaid') {
                if (! $sameAmount) {
                    throw ValidationException::withMessages([
                        'fine_override_reason' => "The {$fineType} fine has already been settled and cannot be adjusted.",
                    ]);
                }

                return;
            }

            if ($amount <= 0) {
                $existingFine->delete();
                $notifications->send(
                    User::query()->findOrFail($borrowing->borrower_id),
                    'fines',
                    'Fine assessment updated',
                    "Your {$fineType} fine was removed during return assessment.",
                    'fine-removed-return-'.$existingFine->getKey(),
                );

                return;
            }

            $existingFine->update([
                'amount' => $amount,
                'reason' => $reason,
                'overdue_days' => $overdueDays,
            ]);

            if (! $sameAmount) {
                $notifications->send(
                    User::query()->findOrFail($borrowing->borrower_id),
                    'fines',
                    'Fine assessment updated',
                    "Your {$fineType} fine was adjusted to PHP ".number_format($amount, 2).'. '.$reason,
                    'fine-adjusted-return-'.$existingFine->getKey(),
                );
            }

            return;
        }

        if ($amount <= 0) {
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

    private function logActivity(Request $request, string $action, string $description, array $metadata = []): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata === [] ? null : $metadata,
            'created_at' => now('Asia/Manila'),
        ]);
    }
}
