@extends('layouts.app')

@section('title', 'Payment ' . $payment->transaction_id)

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            @if ($payment->isSuccessful())
                <div class="alert alert-success d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill fs-3"></i>
                    <div>
                        <strong>Payment successful.</strong>
                        {{ $payment->description() }} has been settled.
                    </div>
                </div>
            @elseif ($payment->status === 'cancelled')
                <div class="alert alert-secondary d-flex align-items-center gap-2">
                    <i class="bi bi-x-circle-fill fs-3"></i>
                    <div>
                        <strong>Payment cancelled.</strong>
                        Nothing has been charged - you can start the payment again whenever you're ready.
                    </div>
                </div>
            @elseif ($payment->status === 'failed')
                <div class="alert alert-danger d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-3"></i>
                    <div>
                        <strong>Payment failed.</strong>
                        {{ $payment->failure_reason ?? 'The gateway did not complete this transaction.' }}
                        If money did leave your account, contact the library with the reference below.
                    </div>
                </div>
            @else
                <div class="alert alert-warning d-flex align-items-center gap-2">
                    <i class="bi bi-hourglass-split fs-3"></i>
                    <div>
                        <strong>Payment not completed yet.</strong>
                        This order is still waiting to be paid.
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><i class="bi bi-receipt"></i> Transaction details</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Reference</dt>
                        <dd class="col-sm-8"><code>{{ $payment->transaction_id }}</code></dd>

                        <dt class="col-sm-4">For</dt>
                        <dd class="col-sm-8">{{ $payment->description() }}</dd>

                        <dt class="col-sm-4">Amount</dt>
                        <dd class="col-sm-8 fw-bold">{{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}</dd>

                        <dt class="col-sm-4">Status</dt>
                        <dd class="col-sm-8">
                            <span class="badge {{ $payment->statusBadgeClass() }} text-capitalize">{{ $payment->status }}</span>
                        </dd>

                        <dt class="col-sm-4">Started</dt>
                        <dd class="col-sm-8">{{ $payment->created_at->format('d M Y, H:i') }}</dd>

                        @if ($payment->paid_at)
                            <dt class="col-sm-4">Paid</dt>
                            <dd class="col-sm-8">{{ $payment->paid_at->format('d M Y, H:i') }}</dd>
                        @endif

                        @if ($payment->card_type)
                            <dt class="col-sm-4">Method</dt>
                            <dd class="col-sm-8">{{ $payment->card_type }}</dd>
                        @endif

                        @if ($payment->bank_tran_id)
                            <dt class="col-sm-4">Bank reference</dt>
                            <dd class="col-sm-8"><code>{{ $payment->bank_tran_id }}</code></dd>
                        @endif

                        @if (auth()->user()->isAdmin())
                            <dt class="col-sm-4">Member</dt>
                            <dd class="col-sm-8">{{ $payment->user->name }} ({{ $payment->user->email }})</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="mt-3 d-flex gap-2">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Back to dashboard</a>
                @if (auth()->user()->isMember())
                    <a href="{{ route('payments.index') }}" class="btn btn-outline-primary">All my payments</a>
                @endif
            </div>
        </div>
    </div>
@endsection
