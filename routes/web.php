<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\BorrowerAuthController;
use App\Http\Controllers\Auth\BorrowerRegistrationController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\BorrowerDashboardController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request, BorrowerAuthController $borrowerAuth) {
    $user = $request->user();

    if ($user instanceof User) {
        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'borrower.dashboard');
    }

    return $borrowerAuth->create();
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [BorrowerAuthController::class, 'create'])->name('login');
    Route::post('/login', [BorrowerAuthController::class, 'store'])->name('login.store');
    Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'store'])->name('admin.login.store');

    Route::get('/borrower/login', [BorrowerAuthController::class, 'create'])->name('borrower.login');
    Route::post('/borrower/login', [BorrowerAuthController::class, 'store'])->name('borrower.login.store');

    Route::get('/register', [BorrowerRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [BorrowerRegistrationController::class, 'store'])->name('register.store');
});

Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

Route::redirect('/borrower/dashboard', '/borrower_dashboard');
Route::redirect('/admin/dashboard', '/admin_dashboard');

Route::middleware(['auth', 'role:'.User::ROLE_BORROWER])->prefix('borrower_dashboard')->group(function (): void {
    Route::get('/', BorrowerDashboardController::class)->name('borrower.dashboard');
    Route::get('/catalog', fn () => Inertia::render('Borrower/BookCatalog'))->name('borrower.catalog');
    Route::get('/requests', fn () => Inertia::render('Borrower/MyRequests'))->name('borrower.requests');
    Route::get('/borrowings', fn () => Inertia::render('Borrower/MyBorrowings'))->name('borrower.borrowings');
    Route::get('/returns', fn () => Inertia::render('Borrower/ReturnRequests'))->name('borrower.returns');
    Route::get('/history', fn () => Inertia::render('Borrower/BorrowingHistory'))->name('borrower.history');
    Route::get('/fines', fn () => Inertia::render('Borrower/MyFines'))->name('borrower.fines');
    Route::get('/notifications', fn () => Inertia::render('Borrower/Notifications'))->name('borrower.notifications');
    Route::get('/profile', fn () => Inertia::render('Borrower/Profile'))->name('borrower.profile');
});

Route::middleware(['auth', 'role:'.User::ROLE_ADMIN])->prefix('admin_dashboard')->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('admin.dashboard');
    Route::get('/books', fn () => Inertia::render('Admin/Books'))->name('admin.books');
    Route::get('/categories', fn () => Inertia::render('Admin/Categories'))->name('admin.categories');
    Route::get('/borrowers', fn () => Inertia::render('Admin/Borrowers'))->name('admin.borrowers');
    Route::get('/requests', fn () => Inertia::render('Admin/BorrowingRequests'))->name('admin.requests');
    Route::get('/borrowings', fn () => Inertia::render('Admin/ActiveBorrowings'))->name('admin.borrowings');
    Route::get('/returns', fn () => Inertia::render('Admin/ReturnRequests'))->name('admin.returns');
    Route::get('/overdue', fn () => Inertia::render('Admin/OverdueBooks'))->name('admin.overdue');
    Route::get('/fines', fn () => Inertia::render('Admin/Fines'))->name('admin.fines');
    Route::get('/reports', fn () => Inertia::render('Admin/Reports'))->name('admin.reports');
    Route::get('/activity-logs', fn () => Inertia::render('Admin/ActivityLogs'))->name('admin.logs');
    Route::get('/notifications', fn () => Inertia::render('Admin/Notifications'))->name('admin.notifications');
    Route::get('/settings', fn () => Inertia::render('Admin/Settings'))->name('admin.settings');
    Route::get('/profile', fn () => Inertia::render('Admin/Profile'))->name('admin.profile');
});

// Development-only prototype preview routes (no DB or authentication required)
if (app()->environment('local')) {
    Route::prefix('prototype/borrower_dashboard')->group(function (): void {
        Route::get('/', fn () => Inertia::render('Borrower/borrower_dashboard', ['prototypeMode' => true]))->name('prototype.borrower.dashboard');
        Route::get('/catalog', fn () => Inertia::render('Borrower/BookCatalog', ['prototypeMode' => true]));
        Route::get('/requests', fn () => Inertia::render('Borrower/MyRequests', ['prototypeMode' => true]));
        Route::get('/borrowings', fn () => Inertia::render('Borrower/MyBorrowings', ['prototypeMode' => true]));
        Route::get('/returns', fn () => Inertia::render('Borrower/ReturnRequests', ['prototypeMode' => true]));
        Route::get('/history', fn () => Inertia::render('Borrower/BorrowingHistory', ['prototypeMode' => true]));
        Route::get('/fines', fn () => Inertia::render('Borrower/MyFines', ['prototypeMode' => true]));
        Route::get('/notifications', fn () => Inertia::render('Borrower/Notifications', ['prototypeMode' => true]));
        Route::get('/profile', fn () => Inertia::render('Borrower/Profile', ['prototypeMode' => true]));
    });

    Route::prefix('prototype/admin_dashboard')->group(function (): void {
        Route::get('/', fn () => Inertia::render('Admin/admin_dashboard', ['prototypeMode' => true]))->name('prototype.admin.dashboard');
        Route::get('/books', fn () => Inertia::render('Admin/Books', ['prototypeMode' => true]));
        Route::get('/categories', fn () => Inertia::render('Admin/Categories', ['prototypeMode' => true]));
        Route::get('/borrowers', fn () => Inertia::render('Admin/Borrowers', ['prototypeMode' => true]));
        Route::get('/requests', fn () => Inertia::render('Admin/BorrowingRequests', ['prototypeMode' => true]));
        Route::get('/borrowings', fn () => Inertia::render('Admin/ActiveBorrowings', ['prototypeMode' => true]));
        Route::get('/returns', fn () => Inertia::render('Admin/ReturnRequests', ['prototypeMode' => true]));
        Route::get('/overdue', fn () => Inertia::render('Admin/OverdueBooks', ['prototypeMode' => true]));
        Route::get('/fines', fn () => Inertia::render('Admin/Fines', ['prototypeMode' => true]));
        Route::get('/reports', fn () => Inertia::render('Admin/Reports', ['prototypeMode' => true]));
        Route::get('/activity-logs', fn () => Inertia::render('Admin/ActivityLogs', ['prototypeMode' => true]));
        Route::get('/notifications', fn () => Inertia::render('Admin/Notifications', ['prototypeMode' => true]));
        Route::get('/settings', fn () => Inertia::render('Admin/Settings', ['prototypeMode' => true]));
        Route::get('/profile', fn () => Inertia::render('Admin/Profile', ['prototypeMode' => true]));
    });
}
