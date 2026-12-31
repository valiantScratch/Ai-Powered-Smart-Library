@extends('layouts.app')

@section('title', 'My Payments')

@section('content')
    <p class="text-muted">
        Every transaction you've made: membership plans, fines and lost-book settlements.
        All payments are processed online through the SSLCommerz gateway.
    </p>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>For</th>
                        <th class="text-end">Amount</th>
                        <th>Status</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->created_at->format('d M Y') }}</td>
                            <td><code class="small">{{ $payment->transaction_id }}</code></td>
                            <td>{{ $payment->description() }}</td>
                            <td class="text-end">{{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}</td>
                            <td><span class="badge {{ $payment->statusBadgeClass() }} text-capitalize">{{ $payment->status }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('payments.show', $payment->transaction_id) }}" class="btn btn-sm btn-outline-secondary">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">You haven't made any payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $payments->links() }}</div>
@endsection
