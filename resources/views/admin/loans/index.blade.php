@extends('layouts.app')

@section('title', $status === 'handover_pending' ? 'Return Requests' : 'Loans')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">{{ $status === 'handover_pending' ? 'Return Requests' : 'Loans' }}</h2>
        @if ($status !== 'handover_pending')
            <a href="{{ route('admin.loans.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Issue a Book</a>
        @endif
    </div>

    @if ($status !== 'handover_pending')
        <ul class="nav nav-pills mb-3">
            @foreach (['active' => 'Active', 'overdue' => 'Overdue', 'returned' => 'Returned', 'lost' => 'Lost', 'all' => 'All'] as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.loans.index', ['status' => $key]) }}">
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Book</th>
                    <th>Copy</th>
                    <th>Issued</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($loans as $loan)
                    <tr class="{{ $loan->status === 'active' && $loan->isOverdue() ? 'table-danger' : '' }}">
                        <td>
                            {{ $loan->user->name }}
                            @if ($loan->user->pending_lost_books_count > 0)
                                <div><a class="badge text-bg-danger text-decoration-none" href="{{ route('admin.lost-books.index', ['status' => 'all']) }}">
                                    {{ $loan->user->pending_lost_books_count }} unresolved lost book case{{ $loan->user->pending_lost_books_count === 1 ? '' : 's' }}
                                </a></div>
                            @endif
                        </td>
                        <td>{{ $loan->bookCopy->book->title }}</td>
                        <td><code>{{ $loan->bookCopy->copy_code }}</code></td>
                        <td>{{ $loan->issued_at->format('d M Y') }}</td>
                        <td>{{ $loan->due_at->format('d M Y') }}</td>
                        <td><span class="badge bg-secondary text-capitalize">{{ $loan->status }}</span></td>
                        <td class="text-end">
                            @if ($loan->handover_requested_at)
                                <div class="small text-primary mb-1">Handover requested {{ $loan->handover_requested_at->format('d M Y H:i') }}</div>
                            @endif
                            @if ($loan->status === 'active')
                                <form action="{{ route('admin.loans.return', $loan) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm {{ $loan->handover_requested_at ? 'btn-primary' : 'btn-success' }}">
                                        {{ $loan->handover_requested_at ? 'Approve Handover' : 'Mark Returned' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.lost-books.store', $loan) }}" method="POST" class="d-inline" onsubmit="return confirm('Report this copy as lost?');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Report Lost</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ $status === 'handover_pending' ? 'No return requests found.' : 'No loans found.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $loans->links() }}
@endsection
