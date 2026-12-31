<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function show(User $user): View
    {
        abort_unless($user->isMember(), 404);

        $user->load('activeMembership.tier');
        $dueLoans = $user->loans()
            ->whereIn('status', ['active', 'overdue'])
            ->with(['bookCopy.book', 'fine'])
            ->orderBy('due_at')
            ->get();
        $loans = $user->loans()
            ->with(['bookCopy.book', 'fine'])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->paginate(20);
        $lostBooks = $user->lostBooks()
            ->with(['bookCopy.book', 'replacementCopy.book'])
            ->latest()
            ->get();

        return view('admin.members.show', [
            'member' => $user,
            'dueLoans' => $dueLoans,
            'loans' => $loans,
            'lostBooks' => $lostBooks,
            'activeLoanCount' => $user->loans()->whereIn('status', ['active', 'overdue'])->count(),
            'overdueLoanCount' => $user->loans()
                ->where(fn ($query) => $query
                    ->where('status', 'overdue')
                    ->orWhere(fn ($query) => $query->where('status', 'active')->whereDate('due_at', '<', today())))
                ->count(),
            'unpaidFineTotal' => $user->fines()->where('status', 'unpaid')->sum('amount'),
            'pendingLostBookCount' => $user->lostBooks()->whereIn('status', ['reported', 'awaiting_payment'])->count(),
        ]);
    }

    public function edit(User $user): View
    {
        abort_unless($user->isMember(), 404);

        return view('admin.members.edit', ['member' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isMember(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'student_id' => ['required', 'string', 'max:50', 'regex:/^[0-9]+$/', Rule::unique('users', 'student_id')->ignore($user->id)],
        ]);

        $user->update($validated);

        return redirect()->route('admin.memberships.index')
            ->with('success', "{$user->name}'s profile has been updated.");
    }

    public function approve(User $user, Notifier $notifier): RedirectResponse
    {
        abort_unless($user->isMember(), 404);

        if ($user->isApproved()) {
            return back()->with('error', "{$user->name}'s account is already approved.");
        }

        $user->update(['approved_at' => now()]);
        $tierName = $user->activeMembership?->tier?->name;
        $notifier->send($user, new WelcomeNotification($tierName), 'welcome', $user);

        return back()->with('success', "{$user->name}'s account has been approved.");
    }
}
