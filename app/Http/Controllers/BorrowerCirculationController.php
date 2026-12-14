<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\NotificationService;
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
        $activeBorrowings = $borrower->borrowings()->whereNull('returned_date')->count();
        $approvedReservations = $borrower->borrowingRequests()->where('status', 'Approved')->count();
        $pendingRequests = $borrower->borrowingRequests()->where('status', 'Pending')->count();

        $books = Book::query()
            ->with('category:id,name')
            ->orderBy('title')
            ->get()
            ->map(fn (Book $book): array => [
                'id' => (int) $book->id,
                'bookCode' => $book->book_code,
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
            'categories' => Category::query()->orderBy('name')->pluck('name')->all(),
            'settings' => $this->settingsProps(),
            'borrowingCount' => $activeBorrowings + $approvedReservations + $pendingRequests,
            'activeBookIds' => $borrower->borrowings()->whereNull('returned_date')->pluck('book_id')->map(fn ($id): int => (int) $id)->all(),
            'requestedBookIds' => $borrower->borrowingRequests()
                ->whereIn('status', ['Pending', 'Approved'])
                ->pluck('book_id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
        ]);
    }

    public function requests(Request $request): Response
    {
        $requests = BorrowingRequest::query()
            ->with('book:id,title')
            ->where('borrower_id', $request->user()->getAuthIdentifier())
            ->latest('request_date')
            ->get()
            ->map(fn (BorrowingRequest $borrowingRequest): array => [
                'id' => (int) $borrowingRequest->id,
                'requestId' => 'REQ-'.$borrowingRequest->id,
                'bookId' => (int) $borrowingRequest->book_id,
                'bookTitle' => $borrowingRequest->book->title,
                'requestDate' => $borrowingRequest->request_date?->format('Y-m-d H:i'),
                'status' => $borrowingRequest->status,
                'notes' => $borrowingRequest->notes,
                'rejectionReason' => $borrowingRequest->rejection_reason,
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
            ->with('borrowing.book:id,title')
            ->whereHas('borrowing', fn ($query) => $query->where('borrower_id', $request->user()->getAuthIdentifier()))
            ->latest('request_date')
            ->get()
            ->map(fn (ReturnRequest $returnRequest): array => [
                'id' => (int) $returnRequest->id,
                'returnId' => 'RET-'.$returnRequest->id,
                'borrowingId' => (int) $returnRequest->borrowing_id,
                'bookTitle' => $returnRequest->borrowing->book->title,
                'requestDate' => $returnRequest->request_date?->format('Y-m-d H:i'),
                'status' => $returnRequest->status,
                'bookCondition' => $returnRequest->book_condition,
                'conditionNotes' => $returnRequest->condition_notes,
                'notes' => $returnRequest->notes,
                'overdueFee' => (float) $returnRequest->overdue_fee,
                'damageFee' => (float) $returnRequest->damage_fee,
            ])
            ->all();

        return Inertia::render('Borrower/ReturnRequests', ['returnRequests' => $returns]);
    }

    public function fines(Request $request): Response
    {
        $userId = $request->user()->getAuthIdentifier();
        $fines = DB::table('fines_management_list')
            ->where('userId', $userId)
            ->orderByDesc('id')
            ->get()
            ->map(fn (object $fine): array => [
                'id' => (int) $fine->id,
                'fineId' => $fine->fineId,
                'borrowingId' => (int) $fine->borrowingId,
                'bookTitle' => $fine->bookTitle,
                'fineType' => $fine->fineType ?? 'Unspecified',
                'reason' => $fine->reason,
                'overdueDays' => $fine->overdueDays === null ? null : (int) $fine->overdueDays,
                'amount' => (float) $fine->amount,
                'status' => $fine->status,
                'assessedDate' => $fine->assessedDate,
                'paidDate' => $fine->paidDate,
            ])
            ->all();

        return Inertia::render('Borrower/MyFines', [
            'fines' => $fines,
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

    public function storeRequest(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $validated, $notifications): void {
            $borrower = User::query()->lockForUpdate()->findOrFail($request->user()->getAuthIdentifier());

            if ($borrower->role !== User::ROLE_BORROWER || $borrower->status !== 'Active') {
                throw ValidationException::withMessages([
                    'book_id' => 'An active borrower account is required to submit a request.',
                ]);
            }

            $book = Book::query()->lockForUpdate()->findOrFail($validated['book_id']);
            if ($book->available_copies < 1) {
                throw ValidationException::withMessages([
                    'book_id' => 'This book has no available copies.',
                ]);
            }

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

            if ($duplicateRequest || $alreadyBorrowed) {
                throw ValidationException::withMessages([
                    'book_id' => 'You already have an active request or borrowing for this book.',
                ]);
            }

            $settings = $this->lockedSettings();
            $activeCount = $borrower->borrowings()->whereNull('returned_date')->count();
            $approvedCount = $borrower->borrowingRequests()->where('status', 'Approved')->count();
            $pendingCount = $borrower->borrowingRequests()->where('status', 'Pending')->count();

            if ($activeCount + $approvedCount + $pendingCount >= (int) $settings->borrowing_limit) {
                throw ValidationException::withMessages([
                    'book_id' => 'You have reached the borrowing limit including pending requests.',
                ]);
            }

            $borrowingRequest = BorrowingRequest::query()->create([
                'borrower_id' => $borrower->getKey(),
                'book_id' => $book->getKey(),
                'request_date' => now(),
                'status' => 'Pending',
                'notes' => $validated['notes'] ?? null,
            ]);
            $notifications->sendToAdmins(
                'borrowing',
                'New borrowing request',
                "{$borrower->name} requested \"{$book->title}\".",
                'borrowing-request-created-'.$borrowingRequest->getKey(),
            );

            $this->logActivity(
                $borrower->getKey(),
                'Borrowing request submitted',
                "Submitted request #{$borrowingRequest->id} for \"{$book->title}\"."
            );
        }, 3);

        return redirect()->route('borrower.catalog', [], 303)->with('status', 'Borrowing request submitted for administrator review.');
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
        ]);

        DB::transaction(function () use ($request, $validated, $notifications): void {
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

            $returnRequest = ReturnRequest::query()->create([
                'borrowing_id' => $borrowing->getKey(),
                'request_date' => now(),
                'status' => 'Pending',
                'notes' => $validated['notes'] ?? null,
            ]);
            $notifications->sendToAdmins(
                'returns',
                'New return request',
                "{$borrower->name} submitted a return request for \"{$borrowing->book->title}\".",
                'return-request-created-'.$returnRequest->getKey(),
            );

            $this->logActivity(
                $borrower->getKey(),
                'Return request submitted',
                "Submitted return request #{$returnRequest->id} for borrowing #{$borrowing->id}."
            );
        }, 3);

        return redirect()->route('borrower.borrowings', [], 303)->with('status', 'Return request submitted for inspection.');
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

    private function coverImageUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL) || str_starts_with($path, '/')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return Storage::disk('public')->url($path);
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
