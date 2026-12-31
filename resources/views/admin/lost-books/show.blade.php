@extends('layouts.app')

@section('title', 'Lost Book Case')

@section('content')
    <h2 class="mb-4">Lost Book Case #{{ $case->id }}</h2>

    <div class="card mb-4">
        <div class="card-body">
            <p class="mb-1"><strong>Member:</strong> {{ $case->user->name }} ({{ $case->user->email }})</p>
            <p class="mb-1"><strong>Book:</strong> {{ $case->bookCopy->book->title }}</p>
            <p class="mb-1"><strong>Copy:</strong> <code>{{ $case->bookCopy->copy_code }}</code></p>
            <p class="mb-1"><strong>Market Price:</strong> {{ number_format($case->bookCopy->book->market_price, 2) }} Tk</p>
            <p class="mb-1"><strong>Reported:</strong> {{ $case->created_at->format('d M Y H:i') }}</p>
            <p class="mb-0">
                <strong>Status:</strong>
                <span class="badge bg-{{ match($case->status) {
                    'reported' => 'warning text-dark',
                    'awaiting_payment' => 'danger',
                    'resolved' => 'success',
                    default => 'secondary',
                } }}">{{ str($case->status)->replace('_', ' ')->title() }}</span>
            </p>
        </div>
    </div>

    @if ($case->status === 'awaiting_payment')
        <div class="alert alert-warning">
            <i class="bi bi-hourglass-split"></i>
            A charge of <strong>{{ number_format((float) $case->total_payable, 2) }} Tk</strong>
            ({{ number_format((float) $case->market_price_snapshot, 2) }} market price +
            {{ number_format((float) $case->processing_charge, 2) }} processing charge) was raised on
            {{ $case->charged_at?->format('d M Y H:i') }}.
            The member settles it online from their "Lost Books" page, and this case closes automatically
            once the payment clears.
        </div>
    @endif

    @if ($case->status === 'reported')
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <h5>Option 1: Replace the Book</h5>
                        <p class="text-muted small">The member provides a replacement copy of the same title. We create a new physical copy record to restore stock.</p>
                        <form action="{{ route('admin.lost-books.resolve', $case) }}" method="POST">
                            @csrf
                            <input type="hidden" name="resolution_type" value="replacement">
                            <button class="btn btn-primary">Resolve as Replacement</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <h5>Option 2: Charge the Member</h5>
                        <p class="text-muted small">
                            Market price ({{ number_format($case->bookCopy->book->market_price, 2) }} Tk)
                            + 20% processing charge
                            = <strong>{{ number_format($case->bookCopy->book->market_price * 1.2, 2) }} Tk</strong>.
                            The member pays this online; the case closes when the payment clears.
                        </p>
                        <form action="{{ route('admin.lost-books.resolve', $case) }}" method="POST">
                            @csrf
                            <input type="hidden" name="resolution_type" value="payment">
                            <button class="btn btn-primary">Raise Charge</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-body">
                <p class="mb-1"><strong>Resolution:</strong> <span class="text-capitalize">{{ $case->resolution_type }}</span></p>
                @if ($case->resolution_type === 'payment')
                    <p class="mb-1"><strong>Total Payable:</strong> {{ number_format((float) $case->total_payable, 2) }} Tk</p>
                    @php $settlement = $case->payments()->successful()->latest()->first(); @endphp
                    @if ($settlement)
                        <p class="mb-1">
                            <strong>Paid online:</strong>
                            <a href="{{ route('payments.show', $settlement->transaction_id) }}"><code>{{ $settlement->transaction_id }}</code></a>
                        </p>
                    @endif
                @else
                    <p class="mb-1"><strong>Replacement Copy:</strong> <code>{{ $case->replacementCopy?->copy_code }}</code></p>
                @endif
                <p class="mb-0"><strong>Resolved:</strong> {{ $case->resolved_at?->format('d M Y H:i') }}</p>
            </div>
        </div>
    @endif

    <a href="{{ route('admin.lost-books.index') }}" class="btn btn-outline-secondary mt-3">&larr; Back to Lost Book Cases</a>
@endsection
