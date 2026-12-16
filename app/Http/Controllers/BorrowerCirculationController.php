<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\LibrarySetting;
use App\Models\ReturnRequest;
use App\Models\ReturnRequestImage;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerCirculationController extends Controller
{
    public function catalog(Request $request): Response
    {
        $borrower = $request->user();
        $activeLoans = Borrowing::query()
            ->where('borrower_id', $borrower->getAuthIdentifier())
            ->whereNull('returned_date')
            ->get(['id', 'book_id']);
        $activeBorrowings = $activeLoans->count();
        $activeRequests = $borrower->borrowingRequests()
            ->whereIn('status', ['Pending', 'Approved'])
            ->get(['book_id', 'status']);
        $approvedReservations = $activeRequests->where('status', 'Approved')->count();
        $pendingRequests = $activeRequests->where('status', 'Pending')->count();
        $returnPendingBorrowingIds = $activeLoans->isEmpty()
            ? collect()
            : ReturnRequest::query()
                ->whereIn('borrowing_id', $activeLoans->pluck('id'))
                ->whereIn('status', ['Pending', 'Approved'])
                ->pluck('borrowing_id');
        $returnPendingBookIds = $activeLoans
            ->whereIn('id', $returnPendingBorrowingIds)
            ->pluck('book_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $books = Book::query()
            ->with('category:id,name')
            ->orderBy('title')
            ->get()
            ->map(fn (Book $book): array => [
                'id' => (int) $book->id,
                'bookCode' => $book->book_code,
                'categoryId' => (int) $book->category_id,
                'title' => $book->title,
                'author' => $book->author,
                'isbn' => $book->isbn,
                'description' => $book->description,
                'category' => $book->category->name,
                'publicationYear' => $book->publication_year,
                'totalCopies' => (int) $book->total_copies,
                'availableCopies' => (int) $book->available_copies,
                'coverImageUrl' => $this->coverImageUrl($book->cover_image),
            ])
            ->all();

        return Inertia::render('Borrower/BookCatalog', [
            'books' => $books,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'settings' => $this->settingsProps(),
            'borrowingCount' => $activeBorrowings + $approvedReservations + $pendingRequests,
            'activeBookIds' => $activeLoans->pluck('book_id')->map(fn ($id): int => (int) $id)->all(),
            'activeBorrowings' => $activeLoans->map(fn (Borrowing $borrowing): array => [
                'bookId' => (int) $borrowing->book_id,
                'borrowingId' => (int) $borrowing->id,
            ])->all(),
            'returnPendingBookIds' => $returnPendingBookIds,
            'requestedBookIds' => $activeRequests
                ->pluck('book_id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
        ]);
    }

    public function requests(Request $request): Response
    {
        $requests = BorrowingRequest::query()
            ->with('book.category:id,name')
            ->where('borrower_id', $request->user()->getAuthIdentifier())
            ->latest('request_date')
            ->get()
            ->map(fn (BorrowingRequest $borrowingRequest): array => [
                'id' => (int) $borrowingRequest->id,
                'requestId' => 'REQ-'.$borrowingRequest->id,
                'bookId' => (int) $borrowingRequest->book_id,
                'bookTitle' => $borrowingRequest->book->title,
                'bookAuthor' => $borrowingRequest->book->author,
                'bookIsbn' => $borrowingRequest->book->isbn,
                'bookCategory' => $borrowingRequest->book->category?->name ?? 'Uncategorized',
                'coverImageUrl' => $this->coverImageUrl($borrowingRequest->book->cover_image),
                'requestDate' => $borrowingRequest->request_date?->format('Y-m-d H:i'),
                'requestedBorrowingDate' => $borrowingRequest->requested_borrowing_date?->format('Y-m-d'),
                'status' => $borrowingRequest->status,
                'notes' => $borrowingRequest->notes,
                'rejectionReason' => $borrowingRequest->rejection_reason,
                'reviewedAt' => $borrowingRequest->reviewed_at?->format('Y-m-d H:i'),
                'releasedAt' => $borrowingRequest->released_at?->format('Y-m-d H:i'),
            ])
            ->all();

        return Inertia::render('Borrower/MyRequests', ['requests' => $requests]);
    }

    public function borrowings(Request $request): Response
    {
        $userId = $request->user()->getAuthIdentifier();
        $pendingReturnIds = ReturnRequest::query()
            ->where('status', 'Pending')
            ->whereHas('borrowing', fn ($query) => $query->where('borrower_id', $userId))
            ->pluck('borrowing_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $borrowings = DB::table('active_borrowings_list as active')
            ->join('books', 'books.id', '=', 'active.bookId')
            ->where('active.userId', $userId)
            ->select('active.*', 'books.author')
            ->orderBy('active.dueDate')
            ->get()
            ->map(fn (object $borrowing): array => [
                'id' => (int) $borrowing->id,
                'transactionId' => $borrowing->transactionId,
                'bookTitle' => $borrowing->bookTitle,
                'author' => $borrowing->author,
                'borrowedDate' => $borrowing->borrowedDate,
                'dueDate' => $borrowing->dueDate,
                'remainingDays' => (int) $borrowing->remainingDays,
                'status' => $borrowing->status,
                'returnPending' => in_array($borrowing->id, $pendingReturnIds, true),
            ])
            ->all();

        return Inertia::render('Borrower/MyBorrowings', ['borrowings' => $borrowings]);
    }

    public function history(Request $request): Response
    {
        $borrowings = Borrowing::query()
            ->with('book:id,title')
            ->withSum('fines as fine_total', 'amount')
            ->where('borrower_id', $request->user()->getAuthIdentifier())
            ->latest('borrowed_date')
            ->get()
            ->map(function (Borrowing $borrowing): array {
                $overdue = $borrowing->returned_date === null && $borrowing->due_date?->lt(today());

                return [
                    'id' => (int) $borrowing->id,
                    'transactionId' => 'TXN-'.$borrowing->id,
                    'bookTitle' => $borrowing->book->title,
                    'borrowedDate' => $borrowing->borrowed_date?->format('Y-m-d'),
                    'dueDate' => $borrowing->due_date?->format('Y-m-d'),
                    'returnedDate' => $borrowing->returned_date?->format('Y-m-d'),
                    'fineAmount' => (float) ($borrowing->fine_total ?? 0),
                    'status' => $borrowing->returned_date !== null
                        ? 'Returned'
                        : ($overdue ? 'Overdue' : 'Borrowed'),
                ];
            })
            ->all();

        return Inertia::render('Borrower/BorrowingHistory', ['history' => $borrowings]);
    }

    public function returnRequests(Request $request): Response
    {
        $returns = ReturnRequest::query()
            ->with([
                'borrowing:id,book_id,borrowed_date,due_date',
                'borrowing.book:id,title,author',
                'images' => fn ($query) => $query
                    ->whereHas('uploader', fn ($query) => $query->where('role', User::ROLE_ADMIN))
                    ->select(['id', 'return_request_id', 'uploaded_by']),
                'images.uploader:id,name,role',
            ])
            ->whereHas('borrowing', fn ($query) => $query->where('borrower_id', $request->user()->getAuthIdentifier()))
            ->latest('request_date')
            ->get()
            ->map(fn (ReturnRequest $returnRequest): array => [
                'id' => (int) $returnRequest->id,
                'returnId' => 'RET-'.$returnRequest->id,
                'borrowingId' => (int) $returnRequest->borrowing_id,
                'transactionId' => 'TXN-'.$returnRequest->borrowing_id,
                'bookTitle' => $returnRequest->borrowing->book->title,
                'bookAuthor' => $returnRequest->borrowing->book->author,
                'borrowedDate' => $returnRequest->borrowing->borrowed_date?->format('Y-m-d'),
                'dueDate' => $returnRequest->borrowing->due_date?->format('Y-m-d'),
                'requestDate' => $returnRequest->request_date?->format('Y-m-d H:i'),
                'processedAt' => $returnRequest->processed_at?->timezone('Asia/Manila')->format('Y-m-d H:i'),
                'status' => $returnRequest->status,
                'bookCondition' => $returnRequest->book_condition,
                'conditionNotes' => $returnRequest->condition_notes,
                'notes' => $returnRequest->notes,
                'overdueFee' => (float) $returnRequest->overdue_fee,
                'damageFee' => (float) $returnRequest->damage_fee,
                'evidenceImages' => $returnRequest->images
                    ->map(fn (ReturnRequestImage $image): array => [
                        'id' => (int) $image->getKey(),
                        'url' => route('borrower.returns.evidence', $image->getKey()),
                        'uploadedByName' => $image->uploader?->name,
                    ])
                    ->all(),
            ])
            ->all();

        return Inertia::render('Borrower/ReturnRequests', ['returnRequests' => $returns]);
    }

    public function fines(Request $request): Response
    {
        $userId = $request->user()->getAuthIdentifier();
        $paymentRecords = FinePayment::query()
            ->select([
                'id', 'fine_id', 'borrower_id', 'payment_method', 'amount', 'reference_number',
                'status', 'submitted_at', 'verified_at', 'rejection_reason', 'proof_path',
            ])
            ->with([
                'fine:id,borrowing_id',
                'fine.borrowing:id,book_id',
                'fine.borrowing.book:id,title',
            ])
            ->where('borrower_id', $userId)
            ->latest('submitted_at')
            ->latest('id')
            ->get();
        $latestPayments = $paymentRecords->unique('fine_id')->keyBy('fine_id');
        $fines = Fine::query()
            ->with(['borrowing.book:id,title,isbn', 'borrowing.returnRequests.images'])
            ->where('borrower_id', $userId)
            ->latest('created_at')
            ->get()
            ->map(function (Fine $fine) use ($latestPayments): array {
                $assessedAt = $fine->created_at?->timezone('Asia/Manila');
                $paidAt = $fine->paid_at?->timezone('Asia/Manila');
                $latestPayment = $latestPayments->get($fine->getKey());

                return [
                    'id' => (int) $fine->getKey(),
                    'fineId' => 'FINE-'.$fine->getKey(),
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
                    'damageEvidence' => $fine->borrowing?->returnRequests
                        ?->flatMap(fn ($rr) => $rr->images ?? collect())
                        ->map(fn ($img) => [
                            'id' => (int) $img->id,
                            'url' => route('borrower.returns.evidence', $img->id),
                        ])
                        ->values()
                        ->all() ?? [],
                    'paidTime' => $paidAt?->format('H:i:s'),
                    'latestPayment' => $latestPayment ? [
                        'id' => (int) $latestPayment->id,
                        'method' => $latestPayment->payment_method,
                        'status' => $latestPayment->status,
                        'referenceNumber' => $latestPayment->reference_number,
                        'submittedAt' => $latestPayment->submitted_at?->timezone('Asia/Manila')->format('Y-m-d h:i A'),
                        'verifiedAt' => $latestPayment->verified_at?->timezone('Asia/Manila')->format('Y-m-d h:i A'),
                        'rejectionReason' => $latestPayment->rejection_reason,
                        'proofUrl' => $latestPayment->proof_path
                            ? route('borrower.fines.proof', $latestPayment->getKey())
                            : null,
                    ] : null,
                ];
            })
            ->all();
        $paymentHistory = $paymentRecords->map(fn (FinePayment $payment): array => [
            'id' => (int) $payment->id,
            'fineId' => 'FINE-'.$payment->fine_id,
            'bookTitle' => $payment->fine?->borrowing?->book?->title ?? 'Unknown',
            'method' => $payment->payment_method,
            'amount' => (float) $payment->amount,
            'referenceNumber' => $payment->reference_number,
            'status' => $payment->status,
            'submittedAt' => $payment->submitted_at?->timezone('Asia/Manila')->format('Y-m-d h:i A'),
            'verifiedAt' => $payment->verified_at?->timezone('Asia/Manila')->format('Y-m-d h:i A'),
            'rejectionReason' => $payment->rejection_reason,
            'proofUrl' => $payment->proof_path
                ? route('borrower.fines.proof', $payment->getKey())
                : null,
        ])
            ->all();
        $librarySetting = LibrarySetting::query()->find(1);

        return Inertia::render('Borrower/MyFines', [
            'fines' => $fines,
            'paymentHistory' => $paymentHistory,
            'gcash' => [
                'accountName' => $librarySetting?->gcash_account_name ?: 'Libra Desk Library',
                'accountNumber' => $librarySetting?->gcash_account_number ?: 'Not configured',
            ],
            'summary' => [
                'total' => array_sum(array_column($fines, 'amount')),
                'paid' => array_sum(array_map(
                    fn (array $fine): float => $fine['status'] === 'Paid' ? $fine['amount'] : 0.0,
                    $fines
                )),
                'unpaid' => array_sum(array_map(
                    fn (array $fine): float => $fine['status'] === 'Unpaid' ? $fine['amount'] : 0.0,
                    $fines
                )),
            ],
            'settings' => $this->settingsProps(),
        ]);
    }

    public function submitFinePayment(Request $request, Fine $fine, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:GCash,Cash'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'proof' => ['required_if:payment_method,GCash', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        DB::transaction(function () use ($request, $fine, $validated, $notifications): void {
            $borrower = User::query()->lockForUpdate()->findOrFail($request->user()->getAuthIdentifier());
            $lockedFine = Fine::query()->where('borrower_id', $borrower->getKey())->lockForUpdate()->findOrFail($fine->getKey());

            if ($lockedFine->status === 'Paid') {
                throw ValidationException::withMessages(['fine' => 'This fine has already been paid.']);
            }

            $pending = FinePayment::query()
                ->where('fine_id', $lockedFine->getKey())
                ->where('status', 'Pending Verification')
                ->lockForUpdate()
                ->exists();
            if ($pending) {
                throw ValidationException::withMessages(['payment' => 'A payment attempt is already pending verification.']);
            }

            $proofPath = null;
            if ($request->hasFile('proof')) {
                $proofPath = $request->file('proof')->store('fine-proofs', 'local');
            }

            $payment = FinePayment::query()->create([
                'fine_id' => $lockedFine->getKey(),
                'borrower_id' => $borrower->getKey(),
                'payment_method' => $validated['payment_method'],
                'amount' => $lockedFine->amount,
                'reference_number' => $validated['reference_number'] ?? null,
                'proof_path' => $proofPath,
                'status' => 'Pending Verification',
                'submitted_at' => now(),
            ]);

            $lockedFine->update(['status' => 'Pending Verification']);

            $notifications->send(
                $borrower,
                'fines',
                'Fine payment submitted',
                'Your '.$validated['payment_method'].' payment for Fine #'.$lockedFine->getKey().' is pending verification.',
                'fine-payment-submitted-'.$payment->getKey(),
            );
            $notifications->sendToAdmins(
                'fine_payment_updates',
                'Fine payment submitted',
                $borrower->name.' submitted '.$validated['payment_method'].' payment for Fine #'.$lockedFine->getKey().' (PHP '.number_format((float) $lockedFine->amount, 2).').',
                'fine-payment-admin-'.$payment->getKey(),
            );
            $this->logActivity(
                $request,
                'Fine payment submitted',
                'Submitted '.$validated['payment_method'].' payment attempt #'.$payment->getKey().' for fine #'.$lockedFine->getKey().'.',
                ['category' => 'Fine Payment']
            );
        }, 3);

        return redirect()->route('borrower.fines', [], 303)->with(
            'status',
            $validated['payment_method'] === 'GCash'
                ? 'GCash payment proof submitted. Pending verification.'
                : 'Cash payment intent recorded. Please proceed to the library counter.'
        );
    }

    public function finePaymentProof(Request $request, FinePayment $payment)
    {
        $borrowerId = $request->user()->getAuthIdentifier();
        if ($request->user()->role !== User::ROLE_ADMIN
            && (int) $payment->borrower_id !== (int) $borrowerId) {
            abort(403);
        }
        abort_if(! $payment->proof_path, 404);

        $disk = Storage::disk('local')->exists($payment->proof_path) ? 'local' : 'public';

        return response()->file(Storage::disk($disk)->path($payment->proof_path));
    }

    public function storeRequest(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'requested_borrowing_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $autoBorrowed = false;
        DB::transaction(function () use ($request, $validated, $notifications, &$autoBorrowed): void {
            $borrower = User::query()->lockForUpdate()->findOrFail($request->user()->getAuthIdentifier());

            if ($borrower->role !== User::ROLE_BORROWER || $borrower->status !== 'Active') {
                throw ValidationException::withMessages([
                    'book_id' => 'An active borrower account is required to submit a request.',
                ]);
            }

            $book = Book::query()->lockForUpdate()->findOrFail($validated['book_id']);
            $duplicateRequest = BorrowingRequest::query()
                ->where('borrower_id', $borrower->getKey())
                ->where('book_id', $book->getKey())
                ->whereIn('status', ['Pending', 'Approved'])
                ->exists();
            $alreadyBorrowed = Borrowing::query()
                ->where('borrower_id', $borrower->getKey())
                ->where('book_id', $book->getKey())
                ->whereNull('returned_date')
                ->exists();

            if ($alreadyBorrowed) {
                throw ValidationException::withMessages([
                    'book_id' => 'You currently have this book borrowed and cannot borrow another copy until it is returned.',
                ]);
            }

            if ($duplicateRequest) {
                throw ValidationException::withMessages([
                    'book_id' => 'You already have an active request for this book.',
                ]);
            }

            if ($book->available_copies < 1) {
                throw ValidationException::withMessages([
                    'book_id' => 'This book has no available copies.',
                ]);
            }

            $settings = $this->lockedSettings();
            if ($settings->block_unpaid_fines && Fine::query()
                ->where('borrower_id', $borrower->getKey())
                ->where('status', 'Unpaid')
                ->exists()) {
                throw ValidationException::withMessages([
                    'book_id' => 'You have unpaid fines and cannot borrow under the current policy.',
                ]);
            }
            $activeCount = $borrower->borrowings()->whereNull('returned_date')->count();
            $approvedCount = $borrower->borrowingRequests()->where('status', 'Approved')->count();
            $pendingCount = $borrower->borrowingRequests()->where('status', 'Pending')->count();

            if ($activeCount + $approvedCount + $pendingCount >= (int) $settings->borrowing_limit) {
                throw ValidationException::withMessages([
                    'book_id' => 'You have reached the borrowing limit including pending requests.',
                ]);
            }

            $requiresApproval = (bool) $settings->require_borrowing_approval;
            $borrowingRequest = BorrowingRequest::query()->create([
                'borrower_id' => $borrower->getKey(),
                'book_id' => $book->getKey(),
                'request_date' => now(),
                'status' => $requiresApproval ? 'Pending' : 'Released',
                'notes' => $validated['notes'] ?? null,
                'requested_borrowing_date' => $validated['requested_borrowing_date'] ?? null,
                'reviewed_at' => $requiresApproval ? null : now(),
                'released_at' => $requiresApproval ? null : now(),
            ]);

            if ($requiresApproval) {
                $notifications->sendToAdmins(
                    'borrowing',
                    'New borrowing request',
                    "{$borrower->name} requested \"{$book->title}\".",
                    'borrowing-request-created-'.$borrowingRequest->getKey(),
                );
            } else {
                $book->decrement('available_copies');
                $borrowing = Borrowing::query()->create([
                    'request_id' => $borrowingRequest->getKey(),
                    'borrower_id' => $borrower->getKey(),
                    'book_id' => $book->getKey(),
                    'borrowed_date' => now(),
                    'due_date' => $this->dueDate($settings),
                    'status' => 'Borrowed',
                ]);
                $autoBorrowed = true;
                $notifications->send(
                    $borrower,
                    'borrowing',
                    'Borrowing request approved',
                    "\"{$book->title}\" is ready for borrowing and due on ".$borrowing->due_date->format('m/d/Y').'.',
                    'borrowing-request-auto-approved-'.$borrowingRequest->getKey(),
                );
                $notifications->sendToAdmins(
                    'borrowing',
                    'Borrowing automatically approved',
                    "{$borrower->name} borrowed \"{$book->title}\" under the current no-approval policy.",
                    'borrowing-request-auto-approved-admin-'.$borrowingRequest->getKey(),
                );
            }
            $notifications->notifyLowInventory(
                $book->refresh(),
                'low-inventory-borrowing-'.$book->getKey().'-'.$borrowingRequest->getKey(),
            );

            $this->logActivity(
                $borrower->getKey(),
                $requiresApproval ? 'Borrowing request submitted' : 'Borrowing request auto-approved',
                ($requiresApproval ? 'Submitted' : 'Auto-approved')." request #{$borrowingRequest->id} for \"{$book->title}\"."
            );
        }, 3);

        return redirect()->route('borrower.catalog', [], 303)->with(
            'status',
            $autoBorrowed ? 'Borrowing approved automatically under the current library policy.' : 'Borrowing request submitted for administrator review.',
        );
    }

    public function cancelRequest(Request $request, BorrowingRequest $borrowingRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $borrowingRequest): void {
            $borrower = User::query()->lockForUpdate()->findOrFail($request->user()->getAuthIdentifier());
            $lockedRequest = BorrowingRequest::query()
                ->where('borrower_id', $borrower->getKey())
                ->lockForUpdate()
                ->findOrFail($borrowingRequest->getKey());

            if (! in_array($lockedRequest->status, ['Pending', 'Approved'], true)) {
                throw ValidationException::withMessages([
                    'request' => 'Only pending or approved requests can be cancelled.',
                ]);
            }

            if ($lockedRequest->borrowing()->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'A released borrowing cannot be cancelled.',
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

            $lockedRequest->update(['status' => 'Cancelled']);
            $this->logActivity(
                $borrower->getKey(),
                'Borrowing request cancelled',
                "Cancelled request #{$lockedRequest->id}."
            );
        }, 3);

        return redirect()->route('borrower.requests', [], 303)->with('status', 'Borrowing request cancelled.');
    }

    public function storeReturnRequest(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'borrowing_id' => ['required', 'integer', 'exists:borrowings,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'evidence' => ['prohibited'],
        ]);

        $autoConfirmed = false;
        DB::transaction(function () use ($request, $validated, $notifications, &$autoConfirmed): void {
            $borrower = User::query()->lockForUpdate()->findOrFail($request->user()->getAuthIdentifier());

            if ($borrower->role !== User::ROLE_BORROWER || $borrower->status !== 'Active') {
                throw ValidationException::withMessages([
                    'borrowing_id' => 'An active borrower account is required to submit a return request.',
                ]);
            }

            $borrowing = Borrowing::query()
                ->where('borrower_id', $borrower->getKey())
                ->lockForUpdate()
                ->findOrFail($validated['borrowing_id']);

            if ($borrowing->returned_date !== null) {
                throw ValidationException::withMessages([
                    'borrowing_id' => 'This book has already been returned.',
                ]);
            }

            $hasOpenReturn = ReturnRequest::query()
                ->where('borrowing_id', $borrowing->getKey())
                ->whereIn('status', ['Pending', 'Approved'])
                ->exists();

            if ($hasOpenReturn) {
                throw ValidationException::withMessages([
                    'borrowing_id' => 'A return request is already being processed for this book.',
                ]);
            }

            $settings = $this->lockedSettings();
            $requiresConfirmation = (bool) $settings->require_return_confirmation;
            $dueDate = Carbon::parse($borrowing->due_date)->startOfDay();
            $overdueDays = $dueDate->lt(today()) ? (int) $dueDate->diffInDays(today()) : 0;
            $overdueFee = round($overdueDays * (float) $settings->overdue_rate, 2);
            $returnRequest = ReturnRequest::query()->create([
                'borrowing_id' => $borrowing->getKey(),
                'request_date' => now(),
                'status' => $requiresConfirmation ? 'Pending' : 'Confirmed',
                'book_condition' => $requiresConfirmation ? null : 'Good Condition',
                'notes' => $validated['notes'] ?? null,
                'damage_fee' => 0,
                'overdue_fee' => $requiresConfirmation ? 0 : $overdueFee,
                'processed_at' => $requiresConfirmation ? null : now(),
            ]);
            if ($requiresConfirmation) {
                $notifications->sendToAdmins(
                    'returns',
                    'New return request',
                    "{$borrower->name} submitted a return request for \"{$borrowing->book->title}\".",
                    'return-request-created-'.$returnRequest->getKey(),
                );
            } else {
                $borrowing->update(['returned_date' => now(), 'status' => 'Returned']);
                $borrowing->book()->increment('available_copies');
                $autoConfirmed = true;
                if ($overdueFee > 0) {
                    $this->assessOverdueFine($borrowing, $overdueFee, $overdueDays, $notifications);
                }
                $notifications->send(
                    $borrower,
                    'returns',
                    'Return confirmed',
                    "Your return of \"{$borrowing->book->title}\" was confirmed automatically by library policy.",
                    'return-auto-confirmed-'.$returnRequest->getKey(),
                );
            }

            $this->logActivity(
                $borrower->getKey(),
                $requiresConfirmation ? 'Return request submitted' : 'Return request auto-confirmed',
                ($requiresConfirmation ? 'Submitted' : 'Auto-confirmed')." return request #{$returnRequest->id} for borrowing #{$borrowing->id}."
            );
        }, 3);

        return redirect()->route('borrower.borrowings', [], 303)->with(
            'status',
            $autoConfirmed ? 'Return confirmed automatically under the current library policy.' : 'Return request submitted for inspection.',
        );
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

    private function assessOverdueFine(
        Borrowing $borrowing,
        float $amount,
        int $overdueDays,
        NotificationService $notifications,
    ): void {
        if (Fine::query()->where('borrowing_id', $borrowing->getKey())->where('fine_type', 'Overdue')->exists()) {
            return;
        }

        $fine = Fine::query()->create([
            'borrowing_id' => $borrowing->getKey(),
            'borrower_id' => $borrowing->borrower_id,
            'fine_type' => 'Overdue',
            'amount' => $amount,
            'reason' => "Overdue by {$overdueDays} days; assessed at PHP ".number_format($amount / max(1, $overdueDays), 2).' per day.',
            'overdue_days' => $overdueDays,
            'status' => 'Unpaid',
        ]);
        $notifications->send(
            $borrowing->borrower,
            'fines',
            'Fine assessed',
            'A fine of PHP '.number_format($amount, 2).' was assessed for an overdue return.',
            'fine-assessed-'.$fine->getKey(),
        );
    }

    private function coverImageUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $parts = parse_url($path);
            if (! in_array(strtolower($parts['host'] ?? ''), ['localhost', '127.0.0.1', '0.0.0.0'], true)) {
                return $path;
            }
            $path = $parts['path'] ?? '';
        }

        if (str_starts_with($path, '/')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return '/storage/'.ltrim($path, '/');
    }

    private function logActivity(int $userId, string $action, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'created_at' => now(),
        ]);
    }
}
