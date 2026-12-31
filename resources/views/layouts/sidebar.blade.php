{{--
    The single navigation menu for the whole application, for both roles.
    Everything that used to be in the top navbar lives here; the top bar
    now only carries the page title and the account dropdown.
--}}
@php
    // Small badge counts so staff can see work waiting for them without
    // opening each screen. Members get their own outstanding-money counts.
    $user = auth()->user();

    if ($user->isAdmin()) {
        $pendingReservations = \App\Models\Reservation::where('status', 'pending')->count();
        $pendingHandoverRequests = \App\Models\Loan::where('status', 'active')->whereNotNull('handover_requested_at')->count();
        $pendingMemberApprovals = \App\Models\User::where('role', 'member')->whereNull('approved_at')->count();
        $openLostBooks = \App\Models\LostBook::whereIn('status', ['reported', 'awaiting_payment'])->count();
    } else {
        $unpaidFines = $user->fines()->where('status', 'unpaid')->count();
        $lostBookCharges = $user->lostBooks()->where('status', 'awaiting_payment')->count();
    }
@endphp

<aside class="app-sidebar">
    <a class="sidebar-brand" href="{{ route('dashboard') }}">
        <i class="bi bi-book"></i>
        <span>Smart Library</span>
    </a>

    <nav class="sidebar-nav">
        <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        @if($user->isAdmin())
            <div class="sidebar-heading">Catalog</div>
            <a class="sidebar-link {{ request()->routeIs('admin.books.*') ? 'active' : '' }}" href="{{ route('admin.books.index') }}">
                <i class="bi bi-journal-bookmark"></i> Books
            </a>

            <div class="sidebar-heading">Circulation</div>
            <a class="sidebar-link {{ request()->routeIs('admin.loans.*') && request()->query('status') !== 'handover_pending' ? 'active' : '' }}" href="{{ route('admin.loans.index') }}">
                <i class="bi bi-arrow-left-right"></i> Loans
            </a>
            <a class="sidebar-link {{ request()->routeIs('admin.reservations.*') && request()->query('status') !== 'ready' ? 'active' : '' }}" href="{{ route('admin.reservations.index') }}">
                <i class="bi bi-bookmark-star"></i> Reservations
                @if($pendingReservations > 0)
                    <span class="badge rounded-pill bg-warning text-dark ms-auto">{{ $pendingReservations }}</span>
                @endif
            </a>
            <a class="sidebar-link {{ request()->routeIs('admin.reservations.index') && request()->query('status') === 'ready' ? 'active' : '' }}" href="{{ route('admin.reservations.index', ['status' => 'ready']) }}">
                <i class="bi bi-check-circle"></i> Ready for Pickup
            </a>
            <a class="sidebar-link {{ request()->routeIs('admin.loans.index') && request()->query('status') === 'handover_pending' ? 'active' : '' }}" href="{{ route('admin.loans.index', ['status' => 'handover_pending']) }}">
                <i class="bi bi-box-arrow-in-down"></i> Return Requests
                @if($pendingHandoverRequests > 0)
                    <span class="badge rounded-pill bg-primary ms-auto">{{ $pendingHandoverRequests }}</span>
                @endif
            </a>
            <a class="sidebar-link {{ request()->routeIs('admin.lost-books.*') ? 'active' : '' }}" href="{{ route('admin.lost-books.index') }}">
                <i class="bi bi-exclamation-triangle"></i> Lost Books
                @if($openLostBooks > 0)
                    <span class="badge rounded-pill bg-danger ms-auto">{{ $openLostBooks }}</span>
                @endif
            </a>

            <div class="sidebar-heading">Members &amp; Money</div>
            <a class="sidebar-link {{ request()->routeIs('admin.memberships.*', 'admin.members.*') ? 'active' : '' }}" href="{{ route('admin.memberships.index') }}">
                <i class="bi bi-people"></i> Members
                @if($pendingMemberApprovals > 0)
                    <span class="badge rounded-pill bg-warning text-dark ms-auto">{{ $pendingMemberApprovals }}</span>
                @endif
            </a>
            <a class="sidebar-link {{ request()->routeIs('admin.membership-tiers.*') ? 'active' : '' }}" href="{{ route('admin.membership-tiers.index') }}">
                <i class="bi bi-layers"></i> Membership Tiers
            </a>
            <a class="sidebar-link {{ request()->routeIs('admin.fines.*') ? 'active' : '' }}" href="{{ route('admin.fines.index') }}">
                <i class="bi bi-cash-coin"></i> Fines
            </a>

            <div class="sidebar-heading">Insights</div>
            <a class="sidebar-link {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}" href="{{ route('admin.analytics.index') }}">
                <i class="bi bi-graph-up"></i> Analytics
            </a>
            <a class="sidebar-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}">
                <i class="bi bi-clipboard-check"></i> Audit Log
            </a>

            <div class="sidebar-heading">System</div>
            <a class="sidebar-link {{ request()->routeIs('admin.ai-settings.*') ? 'active' : '' }}" href="{{ route('admin.ai-settings.edit') }}">
                <i class="bi bi-robot"></i> AI Settings
            </a>
            <a class="sidebar-link {{ request()->routeIs('admin.mail-settings.*') ? 'active' : '' }}" href="{{ route('admin.mail-settings.edit') }}">
                <i class="bi bi-envelope-at"></i> Email Settings
            </a>
        @else
            <div class="sidebar-heading">Browse</div>
            <a class="sidebar-link {{ request()->routeIs('catalog.*') ? 'active' : '' }}" href="{{ route('catalog.index') }}">
                <i class="bi bi-search"></i> Catalog
            </a>

            <div class="sidebar-heading">My Library</div>
            <a class="sidebar-link {{ request()->routeIs('member.profile.*') ? 'active' : '' }}" href="{{ route('member.profile.edit') }}">
                <i class="bi bi-person"></i> My Profile
            </a>
            <a class="sidebar-link {{ request()->routeIs('member.loans.*') ? 'active' : '' }}" href="{{ route('member.loans.index') }}">
                <i class="bi bi-journal-text"></i> My Books
            </a>
            <a class="sidebar-link {{ request()->routeIs('member.reservations.*') ? 'active' : '' }}" href="{{ route('member.reservations.index') }}">
                <i class="bi bi-bookmark-star"></i> My Reservations
            </a>
            <div class="sidebar-heading">Billing</div>
            <a class="sidebar-link {{ request()->routeIs('member.membership.*') ? 'active' : '' }}" href="{{ route('member.membership.index') }}">
                <i class="bi bi-person-badge"></i> Membership
            </a>
            <a class="sidebar-link {{ request()->routeIs('member.fines.*') ? 'active' : '' }}" href="{{ route('member.fines.index') }}">
                <i class="bi bi-cash-coin"></i> My Fines
                @if($unpaidFines > 0)
                    <span class="badge rounded-pill bg-danger ms-auto">{{ $unpaidFines }}</span>
                @endif
            </a>
            <a class="sidebar-link {{ request()->routeIs('member.lost-books.*') ? 'active' : '' }}" href="{{ route('member.lost-books.index') }}">
                <i class="bi bi-exclamation-triangle"></i> Lost Books
                @if($lostBookCharges > 0)
                    <span class="badge rounded-pill bg-danger ms-auto">{{ $lostBookCharges }}</span>
                @endif
            </a>
            <a class="sidebar-link {{ request()->routeIs('payments.*') ? 'active' : '' }}" href="{{ route('payments.index') }}">
                <i class="bi bi-receipt"></i> Payments
            </a>
        @endif
    </nav>

    <div class="sidebar-footer">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="btn btn-outline-light btn-sm w-100" type="submit">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>
    </div>
</aside>
