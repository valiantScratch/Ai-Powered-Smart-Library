@extends('layouts.app')

@section('title', 'My Dashboard')

@section('content')
    <h2 class="mb-4">Welcome, {{ auth()->user()->name }}</h2>

    @if (! $hasActiveMembership)
        <div class="alert alert-warning">
            You do not have an active membership, so you cannot borrow books yet.
            <a href="{{ route('member.membership.index') }}" class="alert-link">Choose a plan</a> -
            Basic is free and starts instantly, and paid plans start as soon as your online payment goes through.
        </div>
    @endif

    @if ($unpaidFines->isNotEmpty() || $lostBookCharges->isNotEmpty())
        <div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <i class="bi bi-exclamation-circle"></i>
                You have money outstanding:
                @if ($unpaidFines->isNotEmpty())
                    <strong>{{ number_format((float) $unpaidFines->sum('amount'), 2) }} Tk</strong> in fines
                @endif
                @if ($unpaidFines->isNotEmpty() && $lostBookCharges->isNotEmpty()) and @endif
                @if ($lostBookCharges->isNotEmpty())
                    <strong>{{ number_format((float) $lostBookCharges->sum('total_payable'), 2) }} Tk</strong> in lost-book charges
                @endif
                - all payable online.
            </div>
            <div class="d-flex gap-2">
                @if ($unpaidFines->isNotEmpty())
                    <a href="{{ route('member.fines.index') }}" class="btn btn-sm btn-danger">Pay fines</a>
                @endif
                @if ($lostBookCharges->isNotEmpty())
                    <a href="{{ route('member.lost-books.index') }}" class="btn btn-sm btn-danger">Pay lost-book charges</a>
                @endif
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-4 col-6">
            <div class="card text-bg-primary h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ $activeLoans->count() }} / {{ $borrowLimit }}</div>
                    <div>Books Currently Borrowed</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-6">
            <div class="card text-bg-danger h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ number_format($unpaidFines->sum('amount'), 2) }} Tk</div>
                    <div>Unpaid Fines</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-6">
            <div class="card text-bg-info h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ $activeReservations->count() }}</div>
                    <div>Active Reservations</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">Currently Borrowed Books</div>
        <div class="card-body">
            @if ($activeLoans->isEmpty())
                <p class="text-muted mb-0">You have no books on loan right now.</p>
            @else
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Issued</th>
                            <th>Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeLoans as $loan)
                            <tr class="{{ $loan->isOverdue() ? 'table-danger' : '' }}">
                                <td>{{ $loan->bookCopy->book->title }}</td>
                                <td>{{ $loan->issued_at->format('d M Y') }}</td>
                                <td>{{ $loan->due_at->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    @if ($membership)
        @php
            $isPaidTier = ($membership->tier->price ?? 0) > 0;
            $isBasicTier = $membership->tier->name === 'Basic';
            // Highlight when the renewal date is within the next 7 days.
            $renewalSoon = ! $isBasicTier
                && $membership->status === 'active'
                && $membership->expires_at !== null
                && $membership->expires_at->isFuture()
                && $membership->expires_at->lte(now()->addDays(7));
        @endphp
        <div class="card mb-4 {{ $renewalSoon && $isPaidTier ? 'border-warning' : '' }}">
            <div class="card-header">Membership</div>
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <strong>{{ $membership->tier->name }}</strong> tier
                    <span class="badge bg-{{ $membership->status === 'active' ? 'success' : 'secondary' }} text-capitalize ms-1">
                        {{ $membership->status }}
                    </span>
                    @if ($isBasicTier)
                        <div class="small text-muted mt-1">Basic stays active automatically. No renewal is required.</div>
                    @else
                        <div class="mt-1 {{ $renewalSoon && $isPaidTier ? 'text-danger fw-semibold' : 'text-muted' }}">
                            <i class="bi bi-arrow-repeat"></i>
                            Renewal due: {{ $membership->expires_at->format('d M Y') }}
                        </div>
                        <div class="small text-muted">
                            @if ($membership->auto_renew)
                                <span class="badge bg-success-subtle text-success-emphasis">Auto-Renewal ON</span>
                                We'll email you a payment link on this date - nothing is charged automatically.
                            @else
                                <span class="badge bg-secondary-subtle text-secondary-emphasis">Auto-Renewal OFF</span>
                                No automatic payment will be taken; renew online before this date or you'll move to the free Basic plan.
                            @endif
                        </div>
                    @endif
                </div>
                <a href="{{ route('member.membership.index') }}" class="btn btn-sm btn-outline-primary">
                    Manage membership
                </a>
            </div>
        </div>
    @endif

    @include('catalog._recommendations')
@endsection
