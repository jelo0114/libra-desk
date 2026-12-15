<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Fine;
use App\Models\ReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $borrower = $request->user();
        $borrowerId = $borrower->getAuthIdentifier();
        $borrowingStats = Borrowing::query()
            ->where('borrower_id', $borrowerId)
            ->selectRaw('SUM(CASE WHEN returned_date IS NULL THEN 1 ELSE 0 END) as active_count')
            ->selectRaw('SUM(CASE WHEN returned_date IS NOT NULL THEN 1 ELSE 0 END) as returned_count')
            ->selectRaw('SUM(CASE WHEN returned_date IS NULL AND due_date < ? THEN 1 ELSE 0 END) as overdue_count', [today()->toDateString()])
            ->firstOrFail();
        $recentBorrowings = Borrowing::query()
            ->with('book:id,title,author')
            ->where('borrower_id', $borrowerId)
            ->whereNull('returned_date')
            ->orderBy('due_date')
            ->limit(5)
            ->get();
        $activeBorrowingCount = (int) $borrowingStats->active_count;
        $activeBookIds = Borrowing::query()
            ->where('borrower_id', $borrowerId)
            ->whereNull('returned_date')
            ->pluck('book_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $requests = BorrowingRequest::query()
            ->with('book:id,title')
            ->where('borrower_id', $borrowerId)
            ->latest('request_date')
            ->limit(3)
            ->get();
        $returnRequests = ReturnRequest::query()
            ->with('borrowing.book:id,title')
            ->whereHas('borrowing', fn ($query) => $query->where('borrower_id', $borrowerId))
            ->latest('request_date')
            ->limit(3)
            ->get();
        $settings = DB::table('circulation_settings')->where('id', 1)->first();

        if ($settings === null) {
            throw new \LogicException('The circulation_settings row with id 1 is missing.');
        }

        $activeRequests = BorrowingRequest::query()
            ->where('borrower_id', $borrowerId)
            ->whereIn('status', ['Pending', 'Approved'])
            ->get(['book_id', 'status']);
        $pendingRequests = $activeRequests->where('status', 'Pending')->count();
        $approvedRequests = $activeRequests->where('status', 'Approved')->count();
        $borrowingLimit = (int) $settings->borrowing_limit;
        $capacityUsed = $activeBorrowingCount + $pendingRequests + $approvedRequests;

        return Inertia::render('Borrower/borrower_dashboard', [
            'borrower' => [
                'name' => $borrower->name,
                'username' => $borrower->username,
                'role' => $borrower->role,
                'member_since' => $borrower->created_at?->format('F j, Y'),
            ],
            'summary' => [
                'borrowedBooks' => $activeBorrowingCount,
                'pendingRequests' => $pendingRequests,
                'returnedBooks' => (int) $borrowingStats->returned_count,
                'overdueBooks' => (int) $borrowingStats->overdue_count,
                'unpaidFines' => (float) Fine::query()
                    ->where('borrower_id', $borrowerId)
                    ->where('status', 'Unpaid')
                    ->sum('amount'),
            ],
            'settings' => [
                'borrowingLimit' => $borrowingLimit,
                'borrowingDays' => (int) $settings->borrowing_days,
                'overdueRate' => (float) $settings->overdue_rate,
            ],
            'capacityUsed' => $capacityUsed,
            'remainingCapacity' => max(0, $borrowingLimit - $capacityUsed),
            'activeBookIds' => $activeBookIds,
            'requestedBookIds' => $activeRequests
                ->pluck('book_id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
            'recentBorrowings' => $recentBorrowings->map(fn (Borrowing $borrowing): array => [
                'id' => (int) $borrowing->id,
                'bookTitle' => $borrowing->book->title,
                'dueDate' => $borrowing->due_date?->format('Y-m-d'),
                'remainingDays' => (int) today()->diffInDays($borrowing->due_date, false),
                'status' => $borrowing->due_date?->lt(today()) ? 'Overdue' : 'Borrowed',
            ])->all(),
            'recentRequests' => $requests->map(fn (BorrowingRequest $borrowingRequest): array => [
                'id' => (int) $borrowingRequest->id,
                'requestId' => 'REQ-'.$borrowingRequest->id,
                'bookTitle' => $borrowingRequest->book->title,
                'requestDate' => $borrowingRequest->request_date?->format('Y-m-d H:i'),
                'status' => $borrowingRequest->status,
            ])->all(),
            'recentReturnRequests' => $returnRequests->map(fn (ReturnRequest $returnRequest): array => [
                'id' => (int) $returnRequest->id,
                'returnId' => 'RET-'.$returnRequest->id,
                'bookTitle' => $returnRequest->borrowing->book->title,
                'requestDate' => $returnRequest->request_date?->format('Y-m-d H:i'),
                'status' => $returnRequest->status,
            ])->all(),
            'recommendedBooks' => Book::query()
                ->with('category:id,name')
                ->where('available_copies', '>', 0)
                ->orderBy('title')
                ->limit(3)
                ->get()
                ->map(fn (Book $book): array => $this->bookProps($book))
                ->all(),
            'recentlyAddedBooks' => Book::query()
                ->with('category:id,name')
                ->latest('created_at')
                ->limit(3)
                ->get()
                ->map(fn (Book $book): array => $this->bookProps($book))
                ->all(),
        ]);
    }

    private function bookProps(Book $book): array
    {
        return [
            'id' => (int) $book->id,
            'title' => $book->title,
            'author' => $book->author,
            'isbn' => $book->isbn,
            'description' => $book->description,
            'category' => $book->category->name,
            'publicationYear' => $book->publication_year,
            'totalCopies' => (int) $book->total_copies,
            'availableCopies' => (int) $book->available_copies,
            'coverImageUrl' => $this->coverImageUrl($book->cover_image),
        ];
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
}
