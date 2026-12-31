<?php

namespace App\Providers;

use App\Models\Fine;
use App\Models\Loan;
use App\Models\LostBook;
use App\Models\Payment;
use App\Models\Reservation;
use App\Observers\FineObserver;
use App\Observers\LoanObserver;
use App\Observers\LostBookObserver;
use App\Observers\ReservationObserver;
use Illuminate\Support\Facades\Route;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Model observers give us automatic audit logging (see
     * app/Observers/) without every controller having to remember to
     * call AuditLogger itself.
     */
    public function boot(): void
    {
        // Laravel's paginator renders Tailwind markup by default; this
        // project uses Bootstrap 5, so without this line every ->links()
        // call across the app renders as unstyled text.
        Paginator::useBootstrapFive();

        // Payments are addressed by their random gateway reference rather
        // than by id, so a transaction page reached from an unauthenticated
        // gateway callback can't be enumerated.
        Route::bind('payment', fn (string $value) => Payment::where('transaction_id', $value)->firstOrFail());

        // SMTP credentials entered in Admin -> Email Settings override
        // whatever .env says. Safe on a fresh clone: MailSettings::apply()
        // returns quietly when the settings table isn't there yet.
        $this->app->make(\App\Services\MailSettings::class)->apply();

        Loan::observe(LoanObserver::class);
        Fine::observe(FineObserver::class);
        LostBook::observe(LostBookObserver::class);
        Reservation::observe(ReservationObserver::class);
    }
}
