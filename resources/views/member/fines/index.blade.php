@extends('layouts.app')

@section('title', 'My Fines')

@section('content')
    @if ($outstanding > 0)
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-exclamation-circle fs-4"></i>
            <div>
                You have <strong>{{ number_format((float) $outstanding, 2) }} Tk</strong> in unpaid fines.
                Pay them online below - fines must be cleared before you can borrow again.
            </div>
        </div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Days Late</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fines as $fine)
                        <tr>
                            <td>{{ $fine->loan->bookCopy->book->title }}</td>
                            <td>{{ $fine->days_late }}</td>
                            <td>{{ number_format((float) $fine->amount, 2) }} Tk</td>
                            <td>
                                <span class="badge bg-{{ match($fine->status) { 'unpaid' => 'danger', 'paid' => 'success', 'waived' => 'secondary', default => 'dark' } }} text-capitalize">
                                    {{ $fine->status }}
                                </span>
                                @if ($fine->notes)
                                    <div class="small text-muted">{{ $fine->notes }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($fine->status === 'unpaid')
                                    <form action="{{ route('member.fines.pay', $fine) }}" method="POST"
                                          onsubmit="return confirm('Continue to the payment gateway to pay {{ number_format((float) $fine->amount, 2) }} Tk?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="bi bi-credit-card"></i> Pay online
                                        </button>
                                    </form>
                                @elseif ($fine->status === 'waived')
                                    <span class="text-muted small">Waived by library staff</span>
                                @else
                                    <span class="text-muted small">
                                        Paid {{ $fine->paid_at?->format('d M Y') }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">You have no fines. Keep it up!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-muted small mt-3">
        Fines are calculated as: 5 Tk/day for days 1-3 late, 10 Tk/day for days 4-10 late, 20 Tk/day from day 11 onward.
        Unpaid fines are paid online through our secure payment gateway. Any administrative adjustment or waiver is reflected above.
    </p>

    <div class="mt-3">{{ $fines->links() }}</div>
@endsection
