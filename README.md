[README.md](https://github.com/user-attachments/files/37041351/README.md)
# AI-Powered Smart University Library Management System

A Laravel 12 + Bootstrap 5 (Blade) university capstone project implementing automated book circulation,
membership management, fines, lost-book handling, a FIFO reservation queue, reviews, demand analytics,
a rule-based AI librarian chatbot, a content-based recommendation
engine, and an email notification system.

## Tech Stack

- **Backend:** Laravel 12 (PHP 8.2+), MySQL
- **Frontend:** Blade templates + Bootstrap 5 (loaded via CDN - no npm build step required to run the app)
- **AI features:** rule-based/algorithmic (no external LLM API, no API key/cost, works fully offline) -
  see `app/Services/ChatbotIntentResolver.php` and `app/Services/RecommendationService.php`

## Setup

1. Copy `.env.example` to `.env` if you don't already have one, and set `DB_DATABASE`, `DB_USERNAME`,
   `DB_PASSWORD` to match your local MySQL (XAMPP defaults: username `root`, empty password).
2. Install PHP dependencies and generate an app key:
   ```
   composer install
   php artisan key:generate
   ```
3. Create the database (e.g. `library-management`) in phpMyAdmin/MySQL, then run migrations:
   ```
   php artisan migrate
   ```
   Only seed a new, disposable database; do not rerun seeders against a database containing user data.
4. Start the app:
   ```
   php artisan serve
   ```
   Visit `http://127.0.0.1:8000`. Bootstrap is loaded from a CDN, so **`npm install`/`npm run dev` is
   optional** - the app works with just the PHP server running.

### Seeded demo accounts (password for all: `password`)

| Role | Email |
|---|---|
| Admin/Librarian | `admin@library.test` |
| Member (Standard tier) | `ayesha@library.test` |
| Member (Basic tier) | `karim@library.test` |
| Member (Premium tier) | `nusrat@library.test` |

## Running the background jobs (fines, reservation expiry, notifications)

Several business rules are enforced by scheduled console commands (see `routes/console.php`). During
local development/demo, run each one manually, or start Laravel's scheduler:

```
php artisan schedule:work
```

Individual commands (all safe to run any time, and safe to re-run - they don't send duplicate emails):

```
php artisan fines:recalculate                        # daily: recompute running fines on overdue loans
php artisan reservations:expire-stale                 # every 15 min: auto-skip missed 24h pickup windows
php artisan notifications:due-date-reminders          # daily: email loans due in 2 days
php artisan notifications:overdue-alerts              # daily: email currently-overdue loans
php artisan notifications:fine-notices                # daily: email unpaid fines
php artisan notifications:reservation-ready-alerts    # daily: email "your reserved copy is ready"
php artisan notifications:membership-expiry-reminders # daily: email memberships expiring within 7 days
```

`MAIL_MAILER` defaults to `log`, so sent emails are written to `storage/logs/laravel.log` instead of
actually being delivered - convenient for a demo without needing real SMTP credentials.

## Key business rules and where they live

| Rule | Implementation |
|---|---|
| Fine formula: graduated 5/10/20 Tk per day by bracket | `app/Services/FineCalculator.php` |
| Borrow limit by membership tier | `App\Models\User::currentBorrowLimit()`, enforced in `app/Services/IssueBookService.php` |
| Reservation queue: max 3 per title, 24h pickup, auto-skip | `app/Services/ReservationService.php`, `app/Console/Commands/ExpireStaleReservations.php` |
| Lost book: replace or pay price + 20% | `app/Services/LostBookService.php` |
| Only borrowers may review | `app/Policies/ReviewPolicy.php` |
| Audit trail of circulation actions | `app/Observers/*.php` -> `audit_logs` table |

## Automated tests

```
php artisan test
```

Covers the fine-calculation formula, membership borrow-limit enforcement, and reservation
queue-depth rules.

## Project structure notes

- Two roles share the `users` table via a `role` column (`admin` / `member`), gated by the
  `role:admin` / `role:member` route middleware (`app/Http/Middleware/EnsureUserHasRole.php`).
- Every migration, model, and service has inline comments explaining the *why* behind each design
  decision, intended to help with understanding and defending the codebase.
