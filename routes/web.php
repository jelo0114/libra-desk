<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminActivityLogController;
use App\Http\Controllers\AdminBackupController;
use App\Http\Controllers\AdminBookController;
use App\Http\Controllers\AdminBorrowerController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\Auth\BorrowerAuthController;
use App\Http\Controllers\Auth\BorrowerRegistrationController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\BorrowerCirculationController;
use App\Http\Controllers\BorrowerDashboardController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CirculationController;
use App\Http\Controllers\ReturnRequestEvidenceController;
use App\Http\Controllers\UserNotificationController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request, BorrowerAuthController $borrowerAuth) {
    $user = $request->user();

    if ($user instanceof User) {
        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'borrower.dashboard');
    }

    return $borrowerAuth->create($request);
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [BorrowerAuthController::class, 'create'])->name('login');
    Route::post('/login', [BorrowerAuthController::class, 'store'])->name('login.store');
    Route::post('/login/forget-account', [BorrowerAuthController::class, 'forgetAccount'])->name('login.forget');

    Route::get('/register', [BorrowerRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [BorrowerRegistrationController::class, 'store'])->name('register.store');

    Route::get('/verify-email', [EmailVerificationController::class, 'show'])->name('verification.notice');
    Route::post('/verify-email', [EmailVerificationController::class, 'verify'])->name('verification.verify');
    Route::post('/verify-email/resend', [EmailVerificationController::class, 'resend'])->name('verification.resend');
    Route::post('/verify-email/change-email', [EmailVerificationController::class, 'changeEmail'])->name('verification.change-email');
});

Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/force-password-change', [ForcePasswordChangeController::class, 'edit'])->name('password.force.edit');
    Route::post('/force-password-change', [ForcePasswordChangeController::class, 'update'])->name('password.force.update');
});

Route::get('/borrower/dashboard', BorrowerDashboardController::class)
    ->middleware(['auth', 'role:'.User::ROLE_BORROWER, 'library.operational'])
    ->name('borrower.dashboard');
Route::get('/admin/dashboard', AdminDashboardController::class)
    ->middleware(['auth', 'role:'.User::ROLE_ADMIN])
    ->name('admin.dashboard');

Route::middleware(['auth', 'role:'.User::ROLE_BORROWER, 'library.operational'])->prefix('borrower_dashboard')->group(function (): void {
    Route::get('/', BorrowerDashboardController::class)->name('borrower.dashboard.legacy');
    Route::get('/catalog', [BorrowerCirculationController::class, 'catalog'])->name('borrower.catalog');
    Route::get('/requests', [BorrowerCirculationController::class, 'requests'])->name('borrower.requests');
    Route::post('/requests', [BorrowerCirculationController::class, 'storeRequest'])->name('borrower.requests.store');
    Route::get('/categories/options', [CategoryController::class, 'options'])->name('borrower.categories.options');
    Route::delete('/requests/{borrowingRequest}', [BorrowerCirculationController::class, 'cancelRequest'])->name('borrower.requests.cancel');
    Route::get('/borrowings', [BorrowerCirculationController::class, 'borrowings'])->name('borrower.borrowings');
    Route::post('/returns', [BorrowerCirculationController::class, 'storeReturnRequest'])->name('borrower.returns.store');
    Route::get('/returns', [BorrowerCirculationController::class, 'returnRequests'])->name('borrower.returns');
    Route::get('/returns/evidence/{image}', [ReturnRequestEvidenceController::class, 'show'])->name('borrower.returns.evidence');
    Route::get('/history', [BorrowerCirculationController::class, 'history'])->name('borrower.history');
    Route::get('/fines', [BorrowerCirculationController::class, 'fines'])->name('borrower.fines');
    Route::post('/fines/{fine}/payment', [BorrowerCirculationController::class, 'submitFinePayment'])->name('borrower.fines.payment');
    Route::get('/fine-payments/{payment}/proof', [BorrowerCirculationController::class, 'finePaymentProof'])->name('borrower.fines.proof');
    Route::get('/notifications', [UserNotificationController::class, 'index'])->name('borrower.notifications');
    Route::patch('/notifications/{notification}/read', [UserNotificationController::class, 'markRead'])->name('borrower.notifications.read');
    Route::patch('/notifications/read-all', [UserNotificationController::class, 'markAllRead'])->name('borrower.notifications.read-all');
    Route::get('/settings', [CirculationController::class, 'borrowerSettings'])->name('borrower.settings');
    Route::put('/settings', [AccountController::class, 'updateSettings'])->name('borrower.settings.update');
    Route::put('/settings/notifications', [AccountController::class, 'updateNotifications'])->name('borrower.settings.notifications.update');
    Route::post('/settings/notifications/reset', [AccountController::class, 'resetNotifications'])->name('borrower.settings.notifications.reset');
    Route::get('/profile', [AccountController::class, 'profile'])->name('borrower.profile');
    Route::put('/profile', [AccountController::class, 'updateProfile'])->name('borrower.profile.update');
    Route::put('/password', [AccountController::class, 'updatePassword'])->name('borrower.password.update');
    Route::post('/settings/reset', [AccountController::class, 'resetSettings'])->name('borrower.settings.reset');
    Route::post('/settings/sessions/logout-all', [AccountController::class, 'logoutAllSessions'])->name('borrower.settings.sessions.logout-all');
});

Route::delete('/borrower_dashboard/account', [AccountController::class, 'destroy'])
    ->middleware(['auth', 'role:'.User::ROLE_BORROWER])
    ->name('borrower.account.destroy');

Route::middleware(['auth', 'role:'.User::ROLE_ADMIN])->prefix('admin_dashboard')->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('admin.dashboard.legacy');
    Route::post('/requests/{borrowingRequest}/approve', [CirculationController::class, 'approveRequest'])
        ->name('admin.requests.approve');
    Route::post('/requests/{borrowingRequest}/reject', [CirculationController::class, 'rejectRequest'])
        ->name('admin.requests.reject');
    Route::post('/requests/{borrowingRequest}/release', [CirculationController::class, 'releaseRequest'])
        ->name('admin.requests.release');
    Route::post('/returns/{returnRequest}/confirm', [CirculationController::class, 'confirmReturn'])
        ->name('admin.returns.confirm');
    Route::post('/returns/{returnRequest}/reject', [CirculationController::class, 'rejectReturn'])
        ->name('admin.returns.reject');
    Route::post('/fines/{fine}/payment', [CirculationController::class, 'recordPayment'])
        ->name('admin.fines.payment');
    Route::post('/fines/{fine}/payments/verify', [CirculationController::class, 'verifyFinePayment'])
        ->name('admin.fines.payment.verify');
    Route::post('/fines/{fine}/payments/reject', [CirculationController::class, 'rejectFinePayment'])
        ->name('admin.fines.payment.reject');
    Route::get('/fine-payments/{payment}/proof', [BorrowerCirculationController::class, 'finePaymentProof'])
        ->name('admin.fines.proof');
    Route::get('/books', [AdminBookController::class, 'index'])->name('admin.books');
    Route::post('/books/lookup', [AdminBookController::class, 'lookup'])->name('admin.books.lookup');
    Route::get('/books/isbn/generate', [AdminBookController::class, 'generateIsbn'])->name('admin.books.isbn.generate');
    Route::get('/books/isbn', [AdminBookController::class, 'lookupIsbn'])->name('admin.books.isbn');
    Route::post('/books', [AdminBookController::class, 'store'])->name('admin.books.store');
    Route::put('/books/{book}', [AdminBookController::class, 'update'])->name('admin.books.update');
    Route::delete('/books/{book}', [AdminBookController::class, 'destroy'])->name('admin.books.destroy');
    Route::post('/books/{book}/restore-damaged', [AdminBookController::class, 'restoreDamagedCopy'])->name('admin.books.restore-damaged');
    Route::get('/categories', [CategoryController::class, 'index'])->name('admin.categories');
    Route::get('/categories/options', [CategoryController::class, 'options'])->name('admin.categories.options');
    Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('admin.categories.destroy');
    Route::get('/borrowers', [AdminBorrowerController::class, 'index'])->name('admin.borrowers');
    Route::put('/borrowers/{user}', [AdminBorrowerController::class, 'update'])->name('admin.borrowers.update');
    Route::patch('/borrowers/{user}/status', [AdminBorrowerController::class, 'updateStatus'])->name('admin.borrowers.status');
    Route::post('/borrowers/{user}/reset-password', [AdminBorrowerController::class, 'resetPassword'])->name('admin.borrowers.reset-password');
    Route::get('/borrowers/{user}/deletion-eligibility', [AdminBorrowerController::class, 'deletionEligibility'])
        ->name('admin.borrowers.deletion-eligibility');
    Route::delete('/borrowers/{user}', [AdminBorrowerController::class, 'destroy'])->name('admin.borrowers.destroy');
    Route::get('/requests', [CirculationController::class, 'borrowingRequests'])->name('admin.requests');
    Route::get('/borrowings', [CirculationController::class, 'activeBorrowings'])->name('admin.borrowings');
    Route::get('/returns', [CirculationController::class, 'returnRequests'])->name('admin.returns');
    Route::get('/returns/evidence/{image}', [ReturnRequestEvidenceController::class, 'show'])->name('admin.returns.evidence');
    Route::get('/overdue', [CirculationController::class, 'overdueBooks'])->name('admin.overdue');
    Route::get('/fines', [CirculationController::class, 'fines'])->name('admin.fines');
    Route::get('/reports', AdminReportController::class)->name('admin.reports');
    Route::get('/activity-logs', AdminActivityLogController::class)->name('admin.logs');
    Route::get('/notifications', [UserNotificationController::class, 'index'])->name('admin.notifications');
    Route::patch('/notifications/{notification}/read', [UserNotificationController::class, 'markRead'])->name('admin.notifications.read');
    Route::patch('/notifications/read-all', [UserNotificationController::class, 'markAllRead'])->name('admin.notifications.read-all');
    Route::get('/settings', [AdminSettingsController::class, 'show'])->name('admin.settings');
    Route::put('/settings', [AdminSettingsController::class, 'update'])->name('admin.settings.update');
    Route::put('/settings/policies', [AdminSettingsController::class, 'updatePolicies'])->name('admin.settings.policies.update');
    Route::post('/settings/policies/reset', [AdminSettingsController::class, 'resetPolicies'])->name('admin.settings.policies.reset');
    Route::put('/settings/notifications', [AdminSettingsController::class, 'updateNotifications'])->name('admin.settings.notifications.update');
    Route::post('/settings/notifications/reset', [AdminSettingsController::class, 'resetNotifications'])->name('admin.settings.notifications.reset');
    Route::post('/backups', [AdminBackupController::class, 'create'])->name('admin.backups.create');
    Route::get('/backups/{backup}/download', [AdminBackupController::class, 'download'])->name('admin.backups.download');
    Route::post('/backups/restore', [AdminBackupController::class, 'restore'])->name('admin.backups.restore');
    Route::put('/account-settings', [AccountController::class, 'updateSettings'])->name('admin.account-settings.update');
    Route::get('/profile', [AccountController::class, 'profile'])->name('admin.profile');
    Route::put('/profile', [AccountController::class, 'updateProfile'])->name('admin.profile.update');
    Route::put('/password', [AccountController::class, 'updatePassword'])->name('admin.password.update');
    Route::post('/settings/reset', [AccountController::class, 'resetSettings'])->name('admin.settings.reset');
    Route::post('/settings/sessions/logout-all', [AccountController::class, 'logoutAllSessions'])->name('admin.settings.sessions.logout-all');
});

// Development-only prototype preview routes (no DB or authentication required)
if (app()->environment('local')) {
    Route::middleware(['auth', 'role:'.User::ROLE_BORROWER])->prefix('prototype/borrower_dashboard')->group(function (): void {
        Route::get('/', fn () => Inertia::render('Borrower/borrower_dashboard', ['prototypeMode' => true]))->name('prototype.borrower.dashboard');
        Route::get('/catalog', fn () => Inertia::render('Borrower/BookCatalog', ['prototypeMode' => true]));
        Route::get('/requests', fn () => Inertia::render('Borrower/MyRequests', ['prototypeMode' => true]));
        Route::get('/borrowings', fn () => Inertia::render('Borrower/MyBorrowings', ['prototypeMode' => true]));
        Route::get('/returns', fn () => Inertia::render('Borrower/ReturnRequests', ['prototypeMode' => true]));
        Route::get('/history', fn () => Inertia::render('Borrower/BorrowingHistory', ['prototypeMode' => true]));
        Route::get('/fines', fn () => Inertia::render('Borrower/MyFines', ['prototypeMode' => true]));
        Route::get('/notifications', fn () => redirect()->route('login'));
        Route::get('/settings', fn () => redirect()->route('login'));
        Route::get('/profile', fn () => redirect()->route('login'));
    });

    Route::middleware(['auth', 'role:'.User::ROLE_ADMIN])->prefix('prototype/admin_dashboard')->group(function (): void {
        Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('prototype.admin.dashboard');
        Route::get('/books', fn () => redirect()->route('admin.books'));
        Route::get('/categories', fn () => Inertia::render('Admin/Categories', ['prototypeMode' => true]));
        Route::get('/borrowers', fn () => redirect()->route('admin.borrowers'));
        Route::get('/requests', fn () => redirect()->route('admin.requests'));
        Route::get('/borrowings', fn () => redirect()->route('admin.borrowings'));
        Route::get('/returns', fn () => redirect()->route('admin.returns'));
        Route::get('/overdue', fn () => redirect()->route('admin.overdue'));
        Route::get('/fines', fn () => redirect()->route('admin.fines'));
        Route::get('/reports', fn () => Inertia::render('Admin/Reports', ['prototypeMode' => true]));
        Route::get('/activity-logs', fn () => Inertia::render('Admin/ActivityLogs', ['prototypeMode' => true]));
        Route::get('/notifications', fn () => redirect()->route('admin.notifications'));
        Route::get('/settings', fn () => redirect()->route('admin.settings'));
        Route::get('/profile', fn () => redirect()->route('admin.profile'));
    });
}
