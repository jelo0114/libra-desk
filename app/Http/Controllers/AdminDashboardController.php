<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\ReturnRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    /**
     * Display the administrator dashboard using the live library database.
     */
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'range' => ['sometimes', 'in:7d,30d'],
        ]);
        $chartRange = $validated['range'] ?? '7d';
        $dayCount = $chartRange === '30d' ? 30 : 7;
        $startDate = today()->subDays($dayCount - 1);
        $endDate = now();

        $summaryRow = DB::table('admin_dashboard_summary')->first();

        if ($summaryRow === null) {
            throw new \LogicException('The admin_dashboard_summary view returned no rows.');
        }

        $summary = [
            'totalBooks' => (int) $summaryRow->totalBooks,
            'availableBooks' => (int) $summaryRow->availableBooks,
            'borrowedBooks' => (int) $summaryRow->borrowedBooks,
            'overdueBooks' => (int) $summaryRow->overdueBooks,
            'totalBorrowers' => (int) $summaryRow->totalBorrowers,
            'pendingBorrowingRequests' => (int) $summaryRow->pendingBorrowingRequests,
            'pendingReturnRequests' => (int) $summaryRow->pendingReturnRequests,
            'outstandingFines' => (float) $summaryRow->outstandingFines,
        ];

        $borrowingCounts = $this->dailyCounts('borrowed_date', $startDate, $endDate);
        $returnCounts = $this->dailyCounts('returned_date', $startDate, $endDate);
        $trendData = collect(range(0, $dayCount - 1))
            ->map(function (int $offset) use ($startDate, $borrowingCounts, $returnCounts): array {
                $date = $startDate->copy()->addDays($offset);
                $key = $date->toDateString();

                return [
                    'date' => $key,
                    'label' => $date->format('M j'),
                    'borrowed' => (int) ($borrowingCounts->get($key) ?? 0),
                    'returned' => (int) ($returnCounts->get($key) ?? 0),
                ];
            })
            ->all();

        $registrationMonthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";
        $registrationStart = now()->startOfMonth()->subMonths(5);
        $registrationCounts = User::query()
            ->where('role', User::ROLE_BORROWER)
            ->whereBetween('created_at', [$registrationStart, now()])
            ->selectRaw("$registrationMonthExpression as registration_month, COUNT(*) as total")
            ->groupByRaw($registrationMonthExpression)
            ->pluck('total', 'registration_month');

        $registrationGrowth = collect(range(0, 5))
            ->map(function (int $offset) use ($registrationStart, $registrationCounts): array {
                $month = $registrationStart->copy()->addMonths($offset);
                $key = $month->format('Y-m');

                return [
                    'label' => $month->format('M'),
                    'count' => (int) ($registrationCounts->get($key) ?? 0),
                ];
            })
            ->all();

        $categoryStats = DB::table('borrowings')
            ->join('books', 'books.id', '=', 'borrowings.book_id')
            ->join('categories', 'categories.id', '=', 'books.category_id')
            ->select('categories.id', 'categories.name')
            ->selectRaw('COUNT(borrowings.id) as borrow_count')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('borrow_count')
            ->limit(6)
            ->get()
            ->map(fn (object $category): array => [
                'name' => $category->name,
                'count' => (int) $category->borrow_count,
            ])
            ->all();

        $recentRequests = BorrowingRequest::query()
            ->with(['borrower:id,name', 'book:id,title'])
            ->latest('request_date')
            ->limit(5)
            ->get()
            ->map(fn (BorrowingRequest $borrowingRequest): array => [
                'id' => $borrowingRequest->id,
                'borrowerName' => $borrowingRequest->borrower->name,
                'bookTitle' => $borrowingRequest->book->title,
                'requestDate' => $borrowingRequest->request_date?->format('Y-m-d H:i'),
                'status' => $borrowingRequest->status,
                'notes' => $borrowingRequest->notes,
                'rejectionReason' => $borrowingRequest->rejection_reason,
            ])
            ->all();

        $activeBorrowings = Borrowing::query()
            ->with(['borrower:id,name', 'book:id,title'])
            ->whereNull('returned_date')
            ->orderBy('due_date')
            ->limit(8)
            ->get()
            ->map(function (Borrowing $borrowing): array {
                $dueDate = Carbon::parse($borrowing->due_date)->startOfDay();
                $daysRemaining = (int) today()->diffInDays($dueDate, false);

                return [
                    'id' => $borrowing->id,
                    'borrowerName' => $borrowing->borrower->name,
                    'bookTitle' => $borrowing->book->title,
                    'dueDate' => $dueDate->toDateString(),
                    'remainingDays' => $daysRemaining,
                    'status' => $daysRemaining < 0
                        ? 'Overdue'
                        : ($daysRemaining === 0 ? 'Due Soon' : 'Borrowed'),
                ];
            })
            ->all();

        $pendingReturns = ReturnRequest::query()
            ->with(['borrowing.borrower:id,name', 'borrowing.book:id,title'])
            ->where('status', 'Pending')
            ->latest('request_date')
            ->limit(5)
            ->get()
            ->map(fn (ReturnRequest $returnRequest): array => [
                'id' => $returnRequest->id,
                'borrowerName' => $returnRequest->borrowing->borrower->name,
                'bookTitle' => $returnRequest->borrowing->book->title,
                'requestDate' => $returnRequest->request_date?->format('Y-m-d H:i'),
                'bookCondition' => $returnRequest->book_condition,
            ])
            ->all();

        $recentActivities = ActivityLog::query()
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (ActivityLog $activity): array => [
                'id' => $activity->id,
                'action' => $activity->action,
                'description' => $activity->description,
                'timestamp' => $activity->created_at?->format('M j, Y g:i A'),
            ])
            ->all();

        $availability = [
            'total' => (int) Book::query()->sum('total_copies'),
            'available' => (int) Book::query()->sum('available_copies'),
            'borrowed' => (int) Borrowing::query()->whereNull('returned_date')->count(),
            'reserved' => (int) BorrowingRequest::query()->where('status', 'Approved')->count(),
            'damaged' => (int) Book::query()->sum('damaged_copies'),
        ];

        return Inertia::render('Admin/admin_dashboard', [
            'admin' => [
                'name' => $request->user()->name,
                'username' => $request->user()->username,
                'role' => $request->user()->role,
                'member_since' => $request->user()->created_at?->format('F j, Y'),
            ],
            'summary' => $summary,
            'chartRange' => $chartRange,
            'trendData' => $trendData,
            'availability' => $availability,
            'categoryStats' => $categoryStats,
            'registrationGrowth' => $registrationGrowth,
            'recentRequests' => $recentRequests,
            'activeBorrowings' => $activeBorrowings,
            'pendingReturns' => $pendingReturns,
            'recentActivities' => $recentActivities,
            'prototypeMode' => false,
        ]);
    }

    /**
     * Return transaction counts keyed by calendar date, including only existing rows.
     *
     * @return Collection<string, int>
     */
    private function dailyCounts(string $column, Carbon $startDate, Carbon $endDate): Collection
    {
        return Borrowing::query()
            ->whereNotNull($column)
            ->whereBetween($column, [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->selectRaw("DATE({$column}) as transaction_date, COUNT(*) as total")
            ->groupByRaw("DATE({$column})")
            ->pluck('total', 'transaction_date');
    }

}
