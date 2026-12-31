<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\LostBook;
use App\Services\LostBookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class LostBookController extends Controller
{
    public function __construct(private readonly LostBookService $lostBookService) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: 'reported';

        $cases = LostBook::with(['user', 'bookCopy.book'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.lost-books.index', ['cases' => $cases, 'status' => $status]);
    }

    /** Staff reports a copy lost on a member's behalf (e.g. the member called in). */
    public function store(Request $request, Loan $loan): RedirectResponse
    {
        try {
            $this->lostBookService->report($loan, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.lost-books.index')->with('success', 'Lost book case opened.');
    }

    public function show(LostBook $lostBook): View
    {
        $lostBook->load(['user', 'bookCopy.book', 'loan']);

        return view('admin.lost-books.show', ['case' => $lostBook]);
    }

    public function resolve(Request $request, LostBook $lostBook): RedirectResponse
    {
        if ($lostBook->status !== 'reported') {
            return back()->with('error', 'This case has already been resolved.');
        }

        $validated = $request->validate([
            'resolution_type' => ['required', 'in:replacement,payment'],
        ]);

        if ($validated['resolution_type'] === 'replacement') {
            $resolved = $this->lostBookService->resolveWithReplacement($lostBook);

            return redirect()->route('admin.lost-books.show', $resolved)
                ->with('success', 'Case resolved - a replacement copy has been added to the catalog.');
        }

        // Payment settlements are completed online by the member, so all
        // this does is raise the charge; the case closes when they pay.
        $charged = $this->lostBookService->chargeForPayment($lostBook);

        return redirect()->route('admin.lost-books.show', $charged)
            ->with('success', 'Charge of '.number_format((float) $charged->total_payable, 2)
                .' Tk raised. The case will close automatically once the member pays it online.');
    }
}
