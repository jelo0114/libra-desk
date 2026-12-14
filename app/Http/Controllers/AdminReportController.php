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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AdminReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $tz = 'Asia/Manila';
        $reportSettings = ReportSetting::query()->findOrFail(1);
        $library = LibrarySetting::query()->findOrFail(1);
        $dateTime = fn ($value) => $value ? [
            'Date' => Carbon::parse($value)->timezone($tz)->format($reportSettings->date_format),
            'Time' => Carbon::parse($value)->timezone($tz)->format($reportSettings->time_format),
            '_date' => Carbon::parse($value)->timezone($tz)->toDateString(),
        ] : ['Date' => '—', 'Time' => '—', '_date' => ''];

        $books = Book::with('category')->orderBy('title')->get()->map(fn (Book $b) => [
            'ID' => $b->id,
            'Book Identifier' => $b->book_code,
            'ISBN' => $b->isbn,
            'Title' => $b->title,
            'Author' => $b->author,
            'Category' => $b->category?->name ?? 'Uncategorized',
            'Available' => $b->available_copies,
            'Total' => $b->total_copies,
            'Damaged' => $b->damaged_copies,
            'Destroyed' => $b->destroyed_copies,
            'Lost' => $b->lost_copies,
            ...$dateTime($b->created_at),
        ]);

        $borrowRequests = BorrowingRequest::with(['borrower', 'book'])
            ->latest('created_at')
            ->get()
            ->map(fn (BorrowingRequest $r) => [
                'ID' => 'REQ-'.$r->id,
                'ISBN' => $r->book?->isbn ?? '—',
                'Borrower' => $r->borrower?->name ?? 'Unknown',
                'Book' => $r->book?->title ?? 'Unknown',
                'Status' => ucfirst($r->status),
                ...$dateTime($r->reviewed_at ?? $r->request_date),
            ]);

        $returns = ReturnRequest::with(['borrowing.borrower', 'borrowing.book'])
            ->latest('created_at')
            ->get()
            ->map(fn (ReturnRequest $r) => [
                'ID' => 'RET-'.$r->id,
                'ISBN' => $r->borrowing?->book?->isbn ?? '—',
                'Borrower' => $r->borrowing?->borrower?->name ?? 'Unknown',
                'Book' => $r->borrowing?->book?->title ?? 'Unknown',
                'Status' => ucfirst($r->status),
                ...$dateTime($r->processed_at ?? $r->request_date),
            ]);

        $overdue = Borrowing::with(['borrower', 'book'])
            ->where('status', '!=', 'returned')
            ->where('due_date', '<', now($tz))
            ->orderBy('due_date')
            ->get()
            ->map(function (Borrowing $b) use ($tz) {
                $days = (int) Carbon::parse($b->due_date)->timezone($tz)->diffInDays(now($tz));

                return [
                    'ID' => 'BRW-'.$b->id,
                    'ISBN' => $b->book?->isbn ?? '—',
                    'Borrower' => $b->borrower?->name ?? 'Unknown',
                    'Book' => $b->book?->title ?? 'Unknown',
                    'OverdueDays' => max(1, $days),
                    'Date' => Carbon::parse($b->due_date)->timezone($tz)->format($reportSettings->date_format),
                    'Time' => '—',
                    '_date' => $b->due_date?->timezone($tz)->toDateString(),
                ];
            });

        $borrowers = User::where('role', User::ROLE_BORROWER)
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'ID' => $u->id,
                'Name' => $u->name,
                'Username' => $u->username,
                'Status' => ucfirst($u->status ?? 'active'),
                ...$dateTime($u->created_at),
            ]);

        $fines = Fine::with(['borrower', 'borrowing.book'])
            ->latest('created_at')
            ->get()
            ->map(fn (Fine $f) => [
                'ID' => 'FINE-'.$f->id,
                'ISBN' => $f->borrowing?->book?->isbn ?? '—',
                'Borrower' => $f->borrower?->name ?? 'Unknown',
                'Book' => $f->borrowing?->book?->title ?? 'Unknown',
                'Fine Reason' => $f->reason ?: ucfirst($f->fine_type ?? 'Overdue'),
                'Amount' => '₱'.number_format((float) $f->amount, 2),
                'Status' => ucfirst($f->status),
                ...$dateTime($f->paid_at ?? $f->created_at),
            ]);

        return Inertia::render('Admin/Reports', [
            'categories' => Category::orderBy('name')->pluck('name'),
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
            'reports' => [
                'Book Inventory Report' => $books,
                'Borrowing Report' => $borrowRequests,
                'Return Report' => $returns,
                'Overdue Books Report' => $overdue,
                'Borrower Report' => $borrowers,
                'Fine Collection Report' => $fines,
            ],
        ]);
    }
}
