<?php

use App\Http\Controllers\Admin\AiSettingController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BookCopyController;
use App\Http\Controllers\Admin\FineController as AdminFineController;
use App\Http\Controllers\Admin\LoanController as AdminLoanController;
use App\Http\Controllers\Admin\LostBookController as AdminLostBookController;
use App\Http\Controllers\Admin\MailSettingController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\MembershipController;
use App\Http\Controllers\Admin\MembershipTierController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Member\FineController as MemberFineController;
use App\Http\Controllers\Member\LoanController as MemberLoanController;
use App\Http\Controllers\Member\LostBookController as MemberLostBookController;
use App\Http\Controllers\Member\MembershipController as MemberMembershipController;
use App\Http\Controllers\Member\ProfileController as MemberProfileController;
use App\Http\Controllers\Member\ReservationController as MemberReservationController;
use App\Http\Controllers\Member\ReviewController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Public landing page.
Route::get('/', [PageController::class, 'home'])->name('home');

/*
| SSLCommerz callbacks.
|
| These run with NO SESSION AT ALL, which is deliberate and load-bearing.
|
| The gateway sends the member back with a cross-site POST from its own
| domain. Our session cookie is SameSite=Lax, so the browser withholds it -
| and if StartSession runs on a request with no session, Laravel helpfully
| creates a brand-new empty one and sets it on the response, OVERWRITING the
| member's real session cookie. The member is silently logged out, and the
| redirect after payment lands on the login page.
|
| Stripping the session/cookie middleware means no replacement cookie is ever
| issued, so the original login survives untouched. The follow-up redirect to
| payments.return is a same-site GET, which does carry the cookie - so the
| member is still logged in when they land back in the app.
|
| Consequences to respect in PaymentController: nothing in these three
| actions may touch the session (no ->with('error', ...) flashes), and CSRF
| cannot be verified - which is safe only because nothing here trusts the
| posted body. Every transaction is re-verified server-to-server with
| SSLCommerz before a single thing is handed over.
*/
Route::middleware([])->withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
    VerifyCsrfToken::class,
    AddQueuedCookiesToResponse::class,
])->group(function () {
    Route::match(['get', 'post'], '/payments/success', [PaymentController::class, 'success'])->name('payments.success');
    Route::match(['get', 'post'], '/payments/fail', [PaymentController::class, 'fail'])->name('payments.fail');
    Route::match(['get', 'post'], '/payments/cancel', [PaymentController::class, 'cancel'])->name('payments.cancel');
    Route::post('/payments/ipn', [PaymentController::class, 'ipn'])->name('payments.ipn');
});

// Guest-only auth routes (a logged-in user shouldn't see the login/register forms).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Everything below requires login.
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Catalog browsing is shared by both roles - only borrowing/reserving
    // actions (added in later phases) are role-restricted.
    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/catalog/{book}', [CatalogController::class, 'show'])->name('catalog.show');

    // AI Librarian Chatbot - shared by both roles.
    Route::post('/chatbot/ask', [ChatbotController::class, 'ask'])->name('chatbot.ask');
    Route::get('/chatbot/history', [ChatbotController::class, 'history'])->name('chatbot.history');

    // Where the gateway callbacks bounce the member back to. A normal
    // same-site GET, so the session cookie IS sent and they are still
    // logged in - this is what turns the outcome into a flash message and
    // returns them to the page they started the payment from.
    Route::get('/payments/return/{transactionId}', [PaymentController::class, 'returnFromGateway'])->name('payments.return');

    // Payment history + receipts. Declared AFTER the gateway callbacks
    // above so /payments/success is never swallowed by the wildcard.
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::resource('books', BookController::class);
        Route::post('books/{book}/copies', [BookCopyController::class, 'store'])->name('books.copies.store');
        Route::patch('books/{book}/copies/{copy}', [BookCopyController::class, 'update'])->name('books.copies.update');
        Route::delete('books/{book}/copies/{copy}', [BookCopyController::class, 'destroy'])->name('books.copies.destroy');

        Route::resource('membership-tiers', MembershipTierController::class)->only(['index', 'edit', 'update']);

        Route::get('memberships', [MembershipController::class, 'index'])->name('memberships.index');
        Route::get('members/{user}', [AdminMemberController::class, 'show'])->name('members.show')->withTrashed();
        Route::get('members/{user}/profile', [AdminMemberController::class, 'edit'])->name('members.profile.edit');
        Route::put('members/{user}/profile', [AdminMemberController::class, 'update'])->name('members.profile.update');
        Route::post('members/{user}/approve', [AdminMemberController::class, 'approve'])->name('members.approve');
        Route::get('members/{user}/membership/assign', [MembershipController::class, 'create'])->name('memberships.create');
        Route::post('members/{user}/membership/assign', [MembershipController::class, 'store'])->name('memberships.store');
        Route::post('memberships/{membership}/cancel', [MembershipController::class, 'cancel'])->name('memberships.cancel');
        Route::post('members/{user}/deactivate', [MembershipController::class, 'deactivate'])->name('members.deactivate');
        Route::delete('members/{user}/permanently', [MembershipController::class, 'permanentlyDelete'])->name('members.permanently-delete')->withTrashed();
        // withTrashed: a deactivated user is soft-deleted, so route-model
        // binding would otherwise 404 before we could restore them.
        Route::post('members/{user}/reactivate', [MembershipController::class, 'reactivate'])->name('members.reactivate')->withTrashed();

        Route::get('loans', [AdminLoanController::class, 'index'])->name('loans.index');
        Route::get('loans/create', [AdminLoanController::class, 'create'])->name('loans.create');
        Route::post('loans', [AdminLoanController::class, 'store'])->name('loans.store');
        Route::post('loans/{loan}/return', [AdminLoanController::class, 'returnBook'])->name('loans.return');
        Route::post('loans/{loan}/report-lost', [AdminLostBookController::class, 'store'])->name('lost-books.store');

        Route::get('fines', [AdminFineController::class, 'index'])->name('fines.index');
        Route::patch('fines/{fine}', [AdminFineController::class, 'update'])->name('fines.update');
        Route::post('fines/{fine}/waive', [AdminFineController::class, 'waive'])->name('fines.waive');

        Route::get('lost-books', [AdminLostBookController::class, 'index'])->name('lost-books.index');
        Route::get('lost-books/{lostBook}', [AdminLostBookController::class, 'show'])->name('lost-books.show');
        Route::post('lost-books/{lostBook}/resolve', [AdminLostBookController::class, 'resolve'])->name('lost-books.resolve');

        Route::get('reservations', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::post('reservations/{reservation}/approve', [AdminReservationController::class, 'approve'])->name('reservations.approve');
        Route::post('reservations/{reservation}/reject', [AdminReservationController::class, 'reject'])->name('reservations.reject');
        Route::post('reservations/{reservation}/fulfil', [AdminReservationController::class, 'fulfil'])->name('reservations.fulfil');
        Route::post('reservations/{reservation}/cancel', [AdminReservationController::class, 'cancel'])->name('reservations.cancel');

        Route::delete('reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('ai-settings', [AiSettingController::class, 'edit'])->name('ai-settings.edit');
        Route::post('ai-settings', [AiSettingController::class, 'update'])->name('ai-settings.update');
        Route::post('ai-settings/test', [AiSettingController::class, 'test'])->name('ai-settings.test');
        Route::post('ai-settings/refresh-models', [AiSettingController::class, 'refreshModels'])->name('ai-settings.refresh-models');

        Route::get('mail-settings', [MailSettingController::class, 'edit'])->name('mail-settings.edit');
        Route::post('mail-settings', [MailSettingController::class, 'update'])->name('mail-settings.update');
        Route::post('mail-settings/test', [MailSettingController::class, 'test'])->name('mail-settings.test');
    });

    Route::prefix('member')->name('member.')->middleware('role:member')->group(function () {
        Route::get('profile', [MemberProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [MemberProfileController::class, 'update'])->name('profile.update');

        Route::get('loans', [MemberLoanController::class, 'index'])->name('loans.index');
        Route::post('loans/{loan}/handover', [MemberLoanController::class, 'requestHandover'])->name('loans.handover');

        Route::get('fines', [MemberFineController::class, 'index'])->name('fines.index');
        Route::post('fines/{fine}/pay', [MemberFineController::class, 'pay'])->name('fines.pay');

        Route::get('lost-books', [MemberLostBookController::class, 'index'])->name('lost-books.index');
        Route::post('loans/{loan}/report-lost', [MemberLostBookController::class, 'store'])->name('lost-books.store');
        Route::post('lost-books/{lostBook}/pay', [MemberLostBookController::class, 'pay'])->name('lost-books.pay');

        Route::get('reservations', [MemberReservationController::class, 'index'])->name('reservations.index');
        Route::post('books/{book}/reserve', [MemberReservationController::class, 'store'])->name('reservations.store');
        Route::delete('reservations/{reservation}', [MemberReservationController::class, 'destroy'])->name('reservations.destroy');

        Route::post('books/{book}/reviews', [ReviewController::class, 'store'])->name('reviews.store');

        // Direct purchase: no librarian approval anywhere in this flow.
        Route::get('membership', [MemberMembershipController::class, 'index'])->name('membership.index');
        Route::post('membership/subscribe/{tier}', [MemberMembershipController::class, 'subscribe'])->name('membership.subscribe');
        Route::post('membership/auto-renew', [MemberMembershipController::class, 'autoRenew'])->name('membership.auto-renew');
        Route::post('membership/invoice/{payment}/pay', [MemberMembershipController::class, 'payPending'])->name('membership.invoice.pay');
    });
});
