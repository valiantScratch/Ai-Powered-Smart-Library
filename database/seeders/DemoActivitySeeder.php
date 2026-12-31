<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\Review;
use App\Models\User;
use App\Services\FineCalculator;
use App\Services\LostBookService;
use App\Services\ReservationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Populates realistic circulation history (loans, fines, reservations,
 * reviews, a resolved lost-book case) on top of the plain catalog/user
 * seed data, so every module - dashboards, analytics, chatbot,
 * notifications - has something believable to demo/defend instead of an
 * empty shell.
 *
 * Deliberately calls the REAL services (FineCalculator, ReservationService,
 * LostBookService) rather than inserting raw rows, so fine amounts and
 * audit-log entries stay consistent with the actual business logic elsewhere
 * in the app.
 */
class DemoActivitySeeder extends Seeder
{
    private FineCalculator $fineCalculator;

    public function run(): void
    {
        $this->fineCalculator = app(FineCalculator::class);

        $admin = User::where('role', 'admin')->firstOrFail();

        // Temporarily authenticate as the admin so AuditLogger (which reads
        // Auth::id()) attributes these seeded actions to a real user
        // instead of "System" in the audit log viewer.
        Auth::login($admin);

        $ayesha = User::where('email', 'ayesha@library.test')->firstOrFail();
        $karim = User::where('email', 'karim@library.test')->firstOrFail();
        $nusrat = User::where('email', 'nusrat@library.test')->firstOrFail();

        $cleanCode = Book::where('title', 'Clean Code')->firstOrFail();
        $orwell1984 = Book::where('title', '1984')->firstOrFail();
        $algorithms = Book::where('title', 'Introduction to Algorithms')->firstOrFail();
        $prideAndPrejudice = Book::where('title', 'Pride and Prejudice')->firstOrFail();
        $greatGatsby = Book::where('title', 'The Great Gatsby')->firstOrFail();
        $sapiens = Book::where('title', 'Sapiens: A Brief History of Humankind')->firstOrFail();
        $freakonomics = Book::where('title', 'Freakonomics')->firstOrFail();
        $republic = Book::where('title', 'The Republic')->firstOrFail();

        // --- Ayesha: one on-time return, one late return (+fine), one active loan, one review ---
        $cleanCodeLoan = $this->historicalReturnedLoan($ayesha, $cleanCode, $admin, issuedDaysAgo: 20, loanPeriodDays: 14, returnedDaysAgo: 7);
        $this->historicalReturnedLoan($ayesha, $orwell1984, $admin, issuedDaysAgo: 25, loanPeriodDays: 14, returnedDaysAgo: 6);
        $this->activeLoan($ayesha, $algorithms, $admin, issuedDaysAgo: 2, loanPeriodDays: 14);
        $this->addReview($ayesha, $cleanCode, $cleanCodeLoan, 5, 'Completely changed how I write code. A must-read for every CS student.');

        // --- Karim: one overdue active loan (with a running fine), one on-time return ---
        $overdueLoan = $this->activeLoan($karim, $prideAndPrejudice, $admin, issuedDaysAgo: 11, loanPeriodDays: 7);
        $this->chargeRunningFine($overdueLoan);
        $this->historicalReturnedLoan($karim, $greatGatsby, $admin, issuedDaysAgo: 15, loanPeriodDays: 7, returnedDaysAgo: 9);

        // --- Nusrat: holds the library's only copy of Sapiens (queue demo below), a loan due in 2 days
        //     (due-date-reminder demo), a lost book resolved via payment, and a review ---
        $sapiensLoan = $this->activeLoan($nusrat, $sapiens, $admin, issuedDaysAgo: 10, loanPeriodDays: 30);
        $this->activeLoan($nusrat, $freakonomics, $admin, issuedDaysAgo: 28, loanPeriodDays: 30);
        $this->lostAndResolveWithPayment($nusrat, $republic, $admin);
        $this->addReview($nusrat, $sapiens, $sapiensLoan, 4, 'Fascinating perspective on human history, a bit long though.');

        // --- Reservation demo: Sapiens has 0 available copies (Nusrat holds the only one).
        //     Karim and one more member request + get APPROVED into the waiting queue,
        //     while Ayesha's request is left PENDING so the admin approval inbox
        //     has something to demo. ---
        $reservations = app(ReservationService::class);
        $reservations->approve($reservations->reserve($karim, $sapiens), $admin);

        $others = User::where('role', 'member')
            ->whereNotIn('email', ['ayesha@library.test', 'karim@library.test', 'nusrat@library.test'])
            ->orderBy('id')
            ->take(3)
            ->get();

        $queueMember = $others->get(0);
        $expiringMember = $others->get(2);

        if ($queueMember) {
            $this->assignMembership($queueMember, 'Basic', months: 12);
            $reservations->approve($reservations->reserve($queueMember, $sapiens), $admin);
        }

        // Left pending on purpose (see comment above).
        $reservations->reserve($ayesha, $sapiens);

        // --- A member whose membership expires soon (membership-expiry-reminder demo) ---
        if ($expiringMember) {
            $this->assignMembership($expiringMember, 'Basic', months: 12, expiresInDays: 5);
        }

        Auth::logout();
    }

    /**
     * Creates a loan that has ALREADY been returned, backdated to look
     * like real history, then applies whatever the return-time
     * consequences would have been (a fine if late) - mirroring what ReturnBookService does, but with
     * custom dates since that service always uses "today".
     */
    private function historicalReturnedLoan(User $member, Book $book, User $admin, int $issuedDaysAgo, int $loanPeriodDays, int $returnedDaysAgo): Loan
    {
        $copy = $this->takeAvailableCopy($book);

        $issuedAt = now()->subDays($issuedDaysAgo);
        $dueAt = $issuedAt->copy()->addDays($loanPeriodDays);
        $returnedAt = now()->subDays($returnedDaysAgo);
        $daysLate = $returnedAt->greaterThan($dueAt) ? (int) $dueAt->diffInDays($returnedAt) : 0;

        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $member->id,
            'issued_by' => $admin->id,
            'received_by' => $admin->id,
            'issued_at' => $issuedAt->toDateString(),
            'due_at' => $dueAt->toDateString(),
            'returned_at' => $returnedAt->toDateString(),
            'status' => 'returned',
        ]);

        $copy->update(['status' => 'available']);

        if ($daysLate > 0) {
            Fine::create([
                'loan_id' => $loan->id,
                'user_id' => $member->id,
                'days_late' => $daysLate,
                'amount' => $this->fineCalculator->calculate($daysLate),
                'status' => 'unpaid',
            ]);
        }

        return $loan;
    }

    /** Creates a currently-active (not yet returned) loan with a custom issue date, so due dates can land in the past or future. */
    private function activeLoan(User $member, Book $book, User $admin, int $issuedDaysAgo, int $loanPeriodDays): Loan
    {
        $copy = $this->takeAvailableCopy($book);
        $issuedAt = now()->subDays($issuedDaysAgo);

        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $member->id,
            'issued_by' => $admin->id,
            'issued_at' => $issuedAt->toDateString(),
            'due_at' => $issuedAt->copy()->addDays($loanPeriodDays)->toDateString(),
            'status' => 'active',
        ]);

        $copy->update(['status' => 'on_loan']);

        return $loan;
    }

    /** Mirrors what the daily fines:recalculate command would have produced for an already-overdue active loan. */
    private function chargeRunningFine(Loan $loan): Fine
    {
        $daysLate = (int) $loan->due_at->diffInDays(now());

        return Fine::create([
            'loan_id' => $loan->id,
            'user_id' => $loan->user_id,
            'days_late' => $daysLate,
            'amount' => $this->fineCalculator->calculate($daysLate),
            'status' => 'unpaid',
        ]);
    }

    private function lostAndResolveWithPayment(User $member, Book $book, User $admin): void
    {
        $loan = $this->activeLoan($member, $book, $admin, issuedDaysAgo: 15, loanPeriodDays: 30);

        $lostBookService = app(LostBookService::class);
        $lostBook = $lostBookService->report($loan, $admin);

        // Raises the charge only - the case now closes when the member pays
        // it online, so the demo data ends in `awaiting_payment`.
        $lostBookService->chargeForPayment($lostBook);
    }

    private function addReview(User $member, Book $book, Loan $loan, int $rating, string $comment): void
    {
        Review::create([
            'book_id' => $book->id,
            'user_id' => $member->id,
            'loan_id' => $loan->id,
            'rating' => $rating,
            'comment' => $comment,
        ]);

    }

    private function assignMembership(User $user, string $tierName, int $months, ?int $expiresInDays = null): Membership
    {
        $tier = MembershipTier::where('name', $tierName)->firstOrFail();

        return Membership::create([
            'user_id' => $user->id,
            'membership_tier_id' => $tier->id,
            'starts_at' => now()->subDays(30),
            'expires_at' => $expiresInDays !== null ? now()->addDays($expiresInDays) : now()->addMonths($months),
            'status' => 'active',
        ]);
    }

    private function takeAvailableCopy(Book $book): BookCopy
    {
        return $book->copies()->where('status', 'available')->firstOrFail();
    }
}
