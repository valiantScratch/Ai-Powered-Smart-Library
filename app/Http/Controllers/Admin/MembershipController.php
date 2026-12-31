<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Lets a librarian assign/renew a member's tier. Renewals reuse assign()
 * (see MembershipService) which opens a fresh membership row rather than
 * editing the old one, preserving history.
 *
 * Members buy their own plans online now, so there is no approval queue
 * here any more - this screen is for staff overrides (comped plans,
 * corrections, deactivations) only.
 */
class MembershipController extends Controller
{
    public function __construct(private readonly MembershipService $memberships) {}

    public function index(Request $request): View
    {
        // withTrashed: deactivated (soft-deleted) accounts stay visible in
        // this list with a "Deactivated" badge and a Reactivate button,
        // instead of silently disappearing.
        $members = User::withTrashed()
            ->where('role', 'member')
            ->with(['activeMembership.tier'])
            ->when($request->string('q')->toString(), fn ($q, $term) => $q->where(
                fn ($q2) => $q2->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('student_id', 'like', "%{$term}%")
            ))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.memberships.index', [
            'members' => $members,
            'q' => $request->string('q')->toString(),
        ]);
    }

    public function create(User $user): View
    {
        return view('admin.memberships.create', [
            'user' => $user,
            'tiers' => MembershipTier::orderBy('max_books')->get(),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'membership_tier_id' => ['required', 'exists:membership_tiers,id'],
            'months' => ['required', 'integer', 'min:1', 'max:36'],
        ]);

        $tier = MembershipTier::findOrFail($validated['membership_tier_id']);
        $this->memberships->assign($user, $tier, $validated['months']);

        return redirect()->route('admin.memberships.index')
            ->with('success', "{$user->name} is now on the {$tier->name} plan.");
    }

    /**
     * Revoke a member's current membership without assigning a new one
     * (e.g. policy violation, refund). The member keeps their account and
     * history but can no longer borrow until a new membership is assigned.
     */
    public function cancel(Membership $membership): RedirectResponse
    {
        if ($membership->status !== 'active') {
            return back()->with('error', 'This membership is not currently active.');
        }

        $membership->update(['status' => 'cancelled']);

        return back()->with('success', "{$membership->user->name}'s membership has been cancelled.");
    }

    /**
     * Deactivate a member's account (soft delete: history is preserved,
     * login is blocked, and they disappear from circulation forms).
     * Blocked while the member still has books out.
     */
    public function deactivate(User $user): RedirectResponse
    {
        if ($user->loans()->where('status', 'active')->exists()) {
            return back()->with('error', "Cannot deactivate {$user->name} - they still have books on loan.");
        }

        $user->memberships()->where('status', 'active')->update(['status' => 'cancelled']);
        $user->delete();

        return back()->with('success', "{$user->name}'s account has been deactivated.");
    }

    /** Restore a previously deactivated account (membership must be re-assigned separately). */
    public function reactivate(User $user): RedirectResponse
    {
        $user->restore();

        return back()->with('success', "{$user->name}'s account has been reactivated. Assign a membership to let them borrow again.");
    }

    /** Permanently erase a member and their associated account history. */
    public function permanentlyDelete(User $user, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($user->isMember(), 404);

        $name = $user->name;
        $userId = $user->id;

        DB::transaction(function () use ($user, $auditLogger, $name, $userId) {
            // Lost-book cases restrict loan deletion, so remove them before
            // the user's loans are removed by the user foreign-key cascade.
            $user->lostBooks()->delete();
            $user->auditLogs()->delete();

            $auditLogger->log(
                'member.permanently_deleted',
                null,
                "Permanently deleted member {$name} (user #{$userId}) and associated account records."
            );

            $user->forceDelete();
        });

        return redirect()->route('admin.memberships.index')
            ->with('success', "{$name}'s account and associated records have been permanently deleted.");
    }
}
