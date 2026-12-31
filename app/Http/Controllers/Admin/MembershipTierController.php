<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MembershipTier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The three tiers (Basic/Standard/Premium) are seeded once and not meant
 * to be freely created/deleted through the UI - only their limits are
 * editable here, so the business rules stay tunable without a redeploy
 * but the tier structure itself stays fixed and predictable.
 */
class MembershipTierController extends Controller
{
    public function index(): View
    {
        return view('admin.membership-tiers.index', [
            'tiers' => MembershipTier::orderBy('max_books')->get(),
        ]);
    }

    public function edit(MembershipTier $membershipTier): View
    {
        return view('admin.membership-tiers.edit', ['tier' => $membershipTier]);
    }

    public function update(Request $request, MembershipTier $membershipTier): RedirectResponse
    {
        $validated = $request->validate([
            'max_books' => ['required', 'integer', 'min:1', 'max:100'],
            'loan_period_days' => ['required', 'integer', 'min:1', 'max:365'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $membershipTier->update($validated);

        return redirect()->route('admin.membership-tiers.index')
            ->with('success', "{$membershipTier->name} tier limits updated.");
    }
}
