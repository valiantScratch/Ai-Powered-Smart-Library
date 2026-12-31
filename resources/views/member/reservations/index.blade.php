@extends('layouts.app')

@section('title', 'My Reservations')

@section('content')

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Status</th>
                    <th>Request Expiry / Pickup Deadline</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservations as $reservation)
                    <tr>
                        <td>{{ $reservation->book->title }}</td>
                        <td>
                            <span class="badge bg-{{ match($reservation->status) {
                                'pending' => 'warning', 'waiting' => 'secondary', 'ready' => 'info',
                                'fulfilled' => 'success', 'expired' => 'danger', 'cancelled' => 'dark',
                                'rejected' => 'danger', default => 'secondary',
                            } }} {{ $reservation->status === 'pending' ? 'text-dark' : '' }} text-capitalize">
                                {{ $reservation->status === 'pending' ? 'Awaiting approval' : $reservation->status }}
                            </span>
                            @if ($reservation->status === 'rejected' && $reservation->decided_by === null)
                                <div class="small text-muted">Request expired at the 8:00 PM closing time.</div>
                            @endif
                        </td>
                        <td>
                            @if ($reservation->status === 'ready')
                                <strong class="text-danger">Pick up by {{ $reservation->pickupDeadlineForRequester()?->format('d M Y H:i') }}</strong>
                            @elseif ($reservation->status === 'pending')
                                <strong>Request expires {{ $reservation->approvalDeadlineForRequester()?->format('d M Y H:i') }}</strong>
                            @elseif ($reservation->status === 'waiting')
                                <span class="small text-muted">Shown when a copy is held for you.</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-end">
                            @if (in_array($reservation->status, ['pending', 'waiting', 'ready']))
                                <form action="{{ route('member.reservations.destroy', $reservation) }}" method="POST" class="d-inline" onsubmit="return confirm('Cancel this reservation?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Cancel</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">You haven't reserved any books yet. Find one in the <a href="{{ route('catalog.index') }}">catalog</a>!</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reservations->links() }}
@endsection
