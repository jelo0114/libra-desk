<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\ReportSetting;
use App\Models\ReturnRequest;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $tz = 'Asia/Manila';
        $reportTypes = [
            'Book Inventory Report',
            'Borrowing Report',
            'Return Report',
            'Overdue Books Report',
            'Borrower Report',
            'Fine Collection Report',
        ];
        $validated = $request->validate([
            'reportType' => ['sometimes', 'string', Rule::in($reportTypes)],
        ]);
        $reportType = $validated['reportType'] ?? $reportTypes[0];
        $reportSettings = ReportSetting::query()->findOrFail(1);
        $library = LibrarySetting::query()->findOrFail(1);
        $dateTime = fn ($value) => $value ? [
            'Date' => Carbon::parse($value)->timezone($tz)->format($reportSettings->date_format),
            'Time' => Carbon::parse($value)->timezone($tz)->format($reportSettings->time_format),
            '_date' => Carbon::parse($value)->timezone($tz)->toDateString(),
        ] : ['Date' => '—', 'Time' => '—', '_date' => ''];
        $reportRows = match ($reportType) {
            'Book Inventory Report' => $this->bookInventoryReport($dateTime),
            'Borrowing Report' => $this->borrowingReport($dateTime),
            'Return Report' => $this->returnReport($dateTime),
            'Overdue Books Report' => $this->overdueBooksReport($reportSettings, $tz),
            'Borrower Report' => $this->borrowerReport($dateTime),
            'Fine Collection Report' => $this->fineCollectionReport($dateTime),
        };

        return Inertia::render('Admin/Reports', [
            'categories' => Category::orderBy('name')->pluck('name'),
            'reportType' => $reportType,
            'generatedAt' => now($tz)->format($reportSettings->date_format.' '.$reportSettings->time_format).' (PHT)',
            'reportSettings' => [
                'header' => $reportSettings->report_header,
                'showLibraryLogo' => $reportSettings->show_library_logo,
                'librarianName' => $reportSettings->librarian_name ?: $library->librarian_name,
                'showSignatureSection' => $reportSettings->show_signature_section,
                'paperSize' => $reportSettings->paper_size,
                'orientation' => $reportSettings->orientation,
                'dateFormat' => $reportSettings->date_format,
                'timeFormat' => $reportSettings->time_format,
                'logoUrl' => $library->logo_path ? Storage::disk('public')->url($library->logo_path) : null,
            ],
            'libraryInformation' => [
                'name' => $library->library_name,
                'address' => $library->address,
                'contactNumber' => $library->contact_number,
                'email' => $library->email_address,
                'librarianName' => $library->librarian_name,
                'operatingDays' => $library->operating_days,
                'openingTime' => $library->opening_time,
                'closingTime' => $library->closing_time,
            ],
            'reports' => [$reportType => $reportRows],
        ]);
    }

    private function bookInventoryReport(Closure $dateTime): Collection
    {
        return Book::query()
            ->select([
                'id', 'book_code', 'isbn', 'title', 'author', 'category_id',
                'available_copies', 'total_copies', 'damaged_copies', 'destroyed_copies',
                'lost_copies', 'created_at',
            ])
            ->with('category:id,name')
            ->orderBy('title')
            ->get()
            ->map(fn (Book $book) => [
                'ID' => $book->id,
                'Book Identifier' => $book->book_code,
                'ISBN' => $book->isbn,
                'Title' => $book->title,
                'Author' => $book->author,
                'Category' => $book->category?->name ?? 'Uncategorized',
                'Available' => $book->available_copies,
                'Total' => $book->total_copies,
                'Damaged' => $book->damaged_copies,
                'Destroyed' => $book->destroyed_copies,
                'Lost' => $book->lost_copies,
                ...$dateTime($book->created_at),
            ]);
    }

    private function borrowingReport(Closure $dateTime): Collection
    {
        return BorrowingRequest::query()
            ->select(['id', 'borrower_id', 'book_id', 'status', 'reviewed_at', 'request_date', 'created_at'])
            ->with(['borrower:id,name', 'book:id,isbn,title'])
            ->latest('created_at')
            ->get()
            ->map(fn (BorrowingRequest $request) => [
                'ID' => 'REQ-'.$request->id,
                'ISBN' => $request->book?->isbn ?? '—',
                'Borrower' => $request->borrower?->name ?? 'Unknown',
                'Book' => $request->book?->title ?? 'Unknown',
                'Status' => ucfirst($request->status),
                ...$dateTime($request->reviewed_at ?? $request->request_date),
            ]);
    }

    private function returnReport(Closure $dateTime): Collection
    {
        return ReturnRequest::query()
            ->select(['id', 'borrowing_id', 'status', 'processed_at', 'request_date', 'created_at'])
            ->with([
                'borrowing:id,borrower_id,book_id',
                'borrowing.borrower:id,name',
                'borrowing.book:id,isbn,title',
            ])
            ->latest('created_at')
            ->get()
            ->map(fn (ReturnRequest $request) => [
                'ID' => 'RET-'.$request->id,
                'ISBN' => $request->borrowing?->book?->isbn ?? '—',
                'Borrower' => $request->borrowing?->borrower?->name ?? 'Unknown',
                'Book' => $request->borrowing?->book?->title ?? 'Unknown',
                'Status' => ucfirst($request->status),
                ...$dateTime($request->processed_at ?? $request->request_date),
            ]);
    }

    private function overdueBooksReport(ReportSetting $settings, string $timezone): Collection
    {
        return Borrowing::query()
            ->select(['id', 'borrower_id', 'book_id', 'status', 'due_date'])
            ->with(['borrower:id,name', 'book:id,isbn,title'])
            ->where('status', '!=', 'returned')
            ->where('due_date', '<', now($timezone))
            ->orderBy('due_date')
            ->get()
            ->map(function (Borrowing $borrowing) use ($settings, $timezone) {
                $days = (int) Carbon::parse($borrowing->due_date)->timezone($timezone)->diffInDays(now($timezone));

                return [
                    'ID' => 'BRW-'.$borrowing->id,
                    'ISBN' => $borrowing->book?->isbn ?? '—',
                    'Borrower' => $borrowing->borrower?->name ?? 'Unknown',
                    'Book' => $borrowing->book?->title ?? 'Unknown',
                    'OverdueDays' => max(1, $days),
                    'Date' => Carbon::parse($borrowing->due_date)->timezone($timezone)->format($settings->date_format),
                    'Time' => '—',
                    '_date' => $borrowing->due_date?->timezone($timezone)->toDateString(),
                ];
            });
    }

    private function borrowerReport(Closure $dateTime): Collection
    {
        return User::query()
            ->select(['id', 'name', 'username', 'status', 'created_at', 'role'])
            ->where('role', User::ROLE_BORROWER)
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'ID' => $user->id,
                'Name' => $user->name,
                'Username' => $user->username,
                'Status' => ucfirst($user->status ?? 'active'),
                ...$dateTime($user->created_at),
            ]);
    }

    private function fineCollectionReport(Closure $dateTime): Collection
    {
        return Fine::query()
            ->select(['id', 'borrower_id', 'borrowing_id', 'fine_type', 'reason', 'amount', 'status', 'paid_at', 'created_at'])
            ->with([
                'borrower:id,name',
                'borrowing:id,book_id',
                'borrowing.book:id,isbn,title',
            ])
            ->latest('created_at')
            ->get()
            ->map(fn (Fine $fine) => [
                'ID' => 'FINE-'.$fine->id,
                'ISBN' => $fine->borrowing?->book?->isbn ?? '—',
                'Borrower' => $fine->borrower?->name ?? 'Unknown',
                'Book' => $fine->borrowing?->book?->title ?? 'Unknown',
                'Fine Reason' => $fine->reason ?: ucfirst($fine->fine_type ?? 'Overdue'),
                'Amount' => '₱'.number_format((float) $fine->amount, 2),
                'Status' => ucfirst($fine->status),
                ...$dateTime($fine->paid_at ?? $fine->created_at),
            ]);
    }
}
