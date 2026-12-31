@extends('layouts.app')

@section('title', $status === 'ready' ? 'Ready for Pickup' : 'Reservations')

@section('content')

    @if ($status !== 'ready')
        <ul class="nav nav-pills mb-3">
            @foreach (['pending' => 'Pending Approval', 'waiting' => 'Waiting', 'fulfilled' => 'Fulfilled', 'expired' => 'Expired', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.reservations.index', ['status' => $key]) }}">
                        {{ $label }}
                        @if ($key === 'pending' && $pendingCount > 0)
                            <span class="badge text-bg-danger ms-1">{{ $pendingCount }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Member</th>
                    <th>Requested</th>
                    <th>Status</th>
                    <th>Request Expiry / Pickup Deadline</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservations as $reservation)
                    <tr>
                        <td>
                            {{ $reservation->book->title }}
                            @if ($reservation->status === 'pending')
                                <div class="small text-muted">
                                    {{ $reservation->book->availableCopiesCount() }} cop{{ $reservation->book->availableCopiesCount() === 1 ? 'y' : 'ies' }} on shelf
                                </div>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.members.show', $reservation->user) }}" class="fw-semibold text-decoration-none">
                                {{ $reservation->user->name }}
                            </a>
                            @if ($reservation->user->pending_lost_books_count > 0)
                                <div class="mt-1">
                                    <a class="badge text-bg-danger text-decoration-none" href="{{ route('admin.lost-books.index', ['status' => 'all']) }}">
                                        {{ $reservation->user->pending_lost_books_count }} unresolved lost book case{{ $reservation->user->pending_lost_books_count === 1 ? '' : 's' }}
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td>{{ $reservation->created_at->copy()->setTimezone($reservation->requesterTimezone())->format('d M Y H:i') }}</td>
                        <td>
                            <span class="badge bg-{{ match($reservation->status) {
                                'pending' => 'warning', 'waiting' => 'secondary', 'ready' => 'info',
                                'fulfilled' => 'success', 'expired' => 'danger', 'cancelled' => 'dark',
                                'rejected' => 'danger', default => 'secondary',
                            } }} {{ $reservation->status === 'pending' ? 'text-dark' : '' }} text-capitalize">{{ $reservation->status }}</span>
                        </td>
                        <td>
                            @if ($reservation->status === 'ready' && $reservation->pickup_deadline)
                                <strong>{{ $reservation->pickupDeadlineForRequester()?->format('d M Y H:i') }}</strong>
                            @elseif ($reservation->status === 'pending')
                                <strong>Request expires {{ $reservation->approvalDeadlineForRequester()?->format('d M Y H:i') }}</strong>
                            @elseif ($reservation->status === 'waiting')
                                <span class="small text-muted">Set when a copy is held.</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($reservation->status === 'pending')
                                <form action="{{ route('admin.reservations.approve', $reservation) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Approve</button>
                                </form>
                                <form action="{{ route('admin.reservations.reject', $reservation) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Reject this reservation request from {{ $reservation->user->name }}?');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                            @elseif ($reservation->status === 'ready')
                                <form action="{{ route('admin.reservations.fulfil', $reservation) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Hand Over Copy</button>
                                </form>
                            @endif
                            @if (in_array($reservation->status, ['waiting', 'ready']))
                                <form action="{{ route('admin.reservations.cancel', $reservation) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Cancel this reservation for {{ $reservation->user->name }}?');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Cancel</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No reservations found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reservations->links() }}
@endsection
