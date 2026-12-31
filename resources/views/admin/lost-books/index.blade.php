@extends('layouts.app')

@section('title', 'Lost Books')

@section('content')

    <ul class="nav nav-pills mb-3">
        @foreach (['reported' => 'Pending Decision', 'awaiting_payment' => 'Awaiting Payment', 'resolved' => 'Resolved', 'all' => 'All'] as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.lost-books.index', ['status' => $key]) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Book</th>
                    <th>Copy</th>
                    <th>Reported</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cases as $case)
                    <tr>
                        <td>{{ $case->user->name }}</td>
                        <td>{{ $case->bookCopy->book->title }}</td>
                        <td><code>{{ $case->bookCopy->copy_code }}</code></td>
                        <td>{{ $case->created_at->format('d M Y') }}</td>
                        <td>
                            <span class="badge bg-{{ match($case->status) {
                                'reported' => 'warning text-dark',
                                'awaiting_payment' => 'danger',
                                'resolved' => 'success',
                                default => 'secondary',
                            } }}">
                                {{ str($case->status)->replace('_', ' ')->title() }}
                            </span>
                            @if ($case->status === 'awaiting_payment')
                                <div class="text-muted small">{{ number_format((float) $case->total_payable, 2) }} Tk due</div>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.lost-books.show', $case) }}" class="btn btn-sm btn-outline-secondary">
                                {{ $case->status === 'reported' ? 'Resolve' : 'View' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No lost book cases.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $cases->links() }}
@endsection
