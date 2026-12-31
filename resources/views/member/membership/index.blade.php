@extends('layouts.app')

@section('title', 'My Membership')

@section('content')
    @php
        $hasActivePlan = $current && $current->status === 'active';
        $isBasicPlan = $hasActivePlan && $currentTier?->name === 'Basic';
    @endphp

    {{-- An unpaid renewal invoice is the most urgent thing on this page. --}}
    @if ($pendingRenewal)
        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <i class="bi bi-hourglass-split"></i>
                You have an outstanding payment of
                <strong>{{ number_format((float) $pendingRenewal->amount, 2) }} {{ $pendingRenewal->currency }}</strong>
                for the {{ $pendingRenewal->meta['tier_name'] ?? 'membership' }} plan.
                @if (! empty($pendingRenewal->meta['renewal_of']))
                    Your paid plan has moved to Basic until the renewal payment is completed.
                @endif
            </div>
            <form action="{{ route('member.membership.invoice.pay', $pendingRenewal->transaction_id) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-warning text-dark fw-semibold">
                    <i class="bi bi-credit-card"></i> Pay now
                </button>
            </form>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-person-badge"></i> Current plan</div>
                <div class="card-body">
                    @if ($hasActivePlan)
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="badge bg-primary fs-6">{{ $currentTier->name }}</span>
                            <span class="text-muted">
                                {{ $currentTier->max_books }} books at a time &middot;
                                {{ $currentTier->loan_period_days }} days per loan
                            </span>
                        </div>
                        @if ($isBasicPlan)
                            <p class="mb-0 text-muted">
                                <i class="bi bi-check-circle text-success"></i>
                                Basic stays active automatically. No renewal date or action is needed.
                            </p>
                        @else
                            <p class="mb-2">
                                <i class="bi bi-calendar-event text-primary"></i>
                                Renewal date: <strong>{{ $current->expires_at->format('d M Y') }}</strong>
                            </p>
                        @endif
                    @else
                        <p class="mb-0 text-muted">
                            You don't have an active membership right now. Choose a plan below to start borrowing -
                            Basic is free and starts instantly, and paid plans start as soon as your online payment goes through.
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi {{ $isBasicPlan ? 'bi-check-circle' : 'bi-arrow-repeat' }}"></i>
                    {{ $isBasicPlan ? 'Basic membership' : 'Auto-Renewal' }}
                </div>
                <div class="card-body d-flex flex-column">
                    @if ($isBasicPlan)
                        <p class="text-muted small mb-0">
                            Your free Basic membership stays active automatically. It has no renewal date or renewal option.
                        </p>
                    @elseif ($hasActivePlan)
                        <form action="{{ route('member.membership.auto-renew') }}" method="POST" id="autoRenewForm">
                            @csrf
                            <input type="hidden" name="auto_renew" value="{{ $current->auto_renew ? 0 : 1 }}">
                            <div class="form-check form-switch fs-5 mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="autoRenewSwitch"
                                       {{ $current->auto_renew ? 'checked' : '' }}
                                       onchange="document.getElementById('autoRenewForm').submit();">
                                <label class="form-check-label fs-6" for="autoRenewSwitch">
                                    Auto-Renewal is <strong>{{ $current->auto_renew ? 'ON' : 'OFF' }}</strong>
                                </label>
                            </div>
                        </form>

                        @if ($current->auto_renew)
                            <p class="text-muted small mb-0">
                                On your renewal date we'll email you a payment link and move you to free Basic until
                                payment is completed. Nothing is ever charged without you completing the payment yourself.
                            </p>
                        @else
                            <p class="text-muted small mb-0">
                                <strong>No automatic payment will be deducted.</strong>
                                Your plan simply ends on its renewal date and you move to the free Basic plan.
                                You can renew manually at any time from the plans below.
                            </p>
                        @endif
                    @else
                        <p class="text-muted small mb-0">Choose a plan first - then you can switch Auto-Renewal on or off here.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Side-by-side plan comparison. Any plan can be bought directly: paid
         plans go straight to the payment gateway, free ones activate at once. --}}
    <h5 class="mb-3">Choose a plan</h5>
    <div class="row g-4">
        @foreach ($tiers as $tier)
            @php
                $isCurrent = $hasActivePlan && $currentTier->id === $tier->id;
                $isCurrentBasic = $isCurrent && $tier->name === 'Basic';
                $isPaid = (float) $tier->price > 0;
                $isDowngrade = $hasActivePlan && $tier->max_books < $currentTier->max_books;

                $confirm = $isCurrentBasic
                    ? ''
                    : ($isCurrent
                    ? 'Renew your '.$tier->name.' plan for another 12 months for '.number_format((float) $tier->price, 0).' Tk?'
                    : ($isDowngrade
                        ? 'Switch to the smaller '.$tier->name.' plan? You will lose the remaining time on your '.$currentTier->name.' plan.'
                        : ($isPaid
                            ? 'Continue to the payment gateway to buy the '.$tier->name.' plan for '.number_format((float) $tier->price, 0).' Tk?'
                            : 'Switch to the free '.$tier->name.' plan?')));
            @endphp
            <div class="col-md-4">
                <div class="card h-100 {{ $isCurrent ? 'border-primary border-2' : '' }}">
                    <div class="card-header text-center {{ $isCurrent ? 'bg-primary text-white' : '' }}">
                        <h5 class="mb-0">{{ $tier->name }}</h5>
                    </div>
                    <div class="card-body text-center d-flex flex-column">
                        <div class="fs-3 fw-bold mb-1">
                            {{ $isPaid ? number_format((float) $tier->price, 0).' Tk/year' : 'Free' }}
                        </div>
                        <ul class="list-unstyled text-start mt-3 mb-4">
                            <li class="mb-2"><i class="bi bi-book text-primary"></i> Borrow up to <strong>{{ $tier->max_books }} books</strong> at a time</li>
                            <li class="mb-2"><i class="bi bi-calendar-week text-primary"></i> Keep each book for <strong>{{ $tier->loan_period_days }} days</strong></li>
                            <li class="mb-2"><i class="bi bi-bookmark-heart text-primary"></i> Reserve books &amp; join waiting queues</li>
                        </ul>

                        <div class="mt-auto">
                            @if ($isCurrentBasic)
                                <button type="button" class="btn btn-outline-primary w-100" disabled>Current plan</button>
                                <div class="form-text">This free plan stays active automatically.</div>
                            @else
                                <form action="{{ route('member.membership.subscribe', $tier) }}" method="POST"
                                      onsubmit="return confirm('{{ $confirm }}');">
                                    @csrf
                                    @if ($isPaid)
                                        <div class="form-check text-start small mb-2">
                                            <input class="form-check-input" type="checkbox" name="auto_renew" value="1"
                                                   id="autoRenew{{ $tier->id }}"
                                                   {{ $current?->auto_renew ? 'checked' : '' }}>
                                            <label class="form-check-label" for="autoRenew{{ $tier->id }}">
                                                Turn on Auto-Renewal
                                            </label>
                                        </div>
                                    @endif
                                    <button type="submit" class="btn w-100 {{ $isCurrent ? 'btn-outline-primary' : 'btn-primary' }}">
                                        @if ($isCurrent)
                                            <i class="bi bi-arrow-repeat"></i> Renew this plan
                                        @elseif ($isPaid)
                                            <i class="bi bi-credit-card"></i> Buy &amp; pay online
                                        @else
                                            Choose {{ $tier->name }}
                                        @endif
                                    </button>
                                </form>
                            @endif

                            @if ($isCurrent && ! $isCurrentBasic)
                                <div class="form-text">This is your current plan.</div>
                            @elseif ($isPaid)
                                <div class="form-text">Secure checkout via SSLCommerz. Activates immediately on payment.</div>
                            @elseif ($isDowngrade)
                                <div class="form-text text-warning">Smaller than your current plan.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($recentPayments->isNotEmpty())
        <h5 class="mt-5 mb-3">Recent membership payments</h5>
        <div class="table-responsive">
            <table class="table table-sm align-middle bg-white">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Plan</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentPayments as $payment)
                        <tr>
                            <td>{{ $payment->created_at->format('d M Y') }}</td>
                            <td>{{ $payment->meta['tier_name'] ?? '-' }}</td>
                            <td>{{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}</td>
                            <td><span class="badge {{ $payment->statusBadgeClass() }} text-capitalize">{{ $payment->status }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('payments.show', $payment->transaction_id) }}" class="btn btn-sm btn-outline-secondary">Receipt</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
