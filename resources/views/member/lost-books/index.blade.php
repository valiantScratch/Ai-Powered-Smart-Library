@extends('layouts.app')

@section('title', 'Lost Books')

@section('content')
    <p class="text-muted">
        If you lose a borrowed book, report it from "My Books". Our staff will then either add a
        replacement copy, or raise a charge of the book's market price plus a 20% processing
        charge - which you settle online here.
    </p>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Reported</th>
                        <th>Resolution</th>
                        <th class="text-end">Amount</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cases as $case)
                        <tr>
                            <td>
                                {{ $case->bookCopy->book->title }}
                                <div class="text-muted small">Copy {{ $case->bookCopy->copy_code }}</div>
                            </td>
                            <td>{{ $case->created_at->format('d M Y') }}</td>
                            <td class="text-capitalize">{{ $case->resolution_type ?? 'Awaiting staff decision' }}</td>
                            <td class="text-end">
                                @if ($case->total_payable)
                                    {{ number_format((float) $case->total_payable, 2) }} Tk
                                    <div class="text-muted small">
                                        {{ number_format((float) $case->market_price_snapshot, 2) }} +
                                        {{ number_format((float) $case->processing_charge, 2) }} processing
                                    </div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ match($case->status) {
                                    'reported' => 'secondary',
                                    'awaiting_payment' => 'danger',
                                    'resolved' => 'success',
                                    default => 'secondary',
                                } }}">
                                    {{ str($case->status)->replace('_', ' ')->title() }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if ($case->isAwaitingPayment())
                                    <form action="{{ route('member.lost-books.pay', $case) }}" method="POST"
                                          onsubmit="return confirm('Continue to the payment gateway to pay {{ number_format((float) $case->total_payable, 2) }} Tk?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="bi bi-credit-card"></i> Pay online
                                        </button>
                                    </form>
                                @elseif ($case->status === 'resolved' && $case->resolution_type === 'replacement')
                                    <span class="text-muted small">Replaced</span>
                                @elseif ($case->status === 'resolved')
                                    <span class="text-muted small">Settled {{ $case->resolved_at?->format('d M Y') }}</span>
                                @else
                                    <span class="text-muted small">No action needed yet</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">You haven't reported any lost books.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $cases->links() }}</div>
@endsection
