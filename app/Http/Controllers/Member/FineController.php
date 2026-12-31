<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A member's own fines. Fines are settled online through the payment
 * gateway. Administrator adjustments and waivers are reflected in the
 * member's fine history.
 */
class FineController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Request $request): View
    {
        $fines = $request->user()->fines()
            ->with('loan.bookCopy.book')
            ->latest()
            ->paginate(15);

        return view('member.fines.index', [
            'fines' => $fines,
            'outstanding' => $request->user()->fines()->where('status', 'unpaid')->sum('amount'),
        ]);
    }

    /** Send the member to the gateway to settle one fine. */
    public function pay(Request $request, Fine $fine): RedirectResponse
    {
        abort_if($fine->user_id !== $request->user()->id, 403, 'This is not your fine.');

        try {
            $payment = $this->payments->forFine($fine);

            return redirect()->away($this->payments->checkoutUrl($payment));
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
