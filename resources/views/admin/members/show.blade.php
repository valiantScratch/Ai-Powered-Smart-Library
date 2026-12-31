@extends('layouts.app')

@section('title', 'Member Profile')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1">{{ $member->name }}</h2>
            <div class="text-muted">Member profile and borrowing history</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.memberships.index') }}" class="btn btn-outline-secondary">Back to Members</a>
            @unless ($member->trashed())
                <a href="{{ route('admin.members.profile.edit', $member) }}" class="btn btn-primary">Edit Profile</a>
            @endunless
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Student ID</div>
                <div class="fw-semibold">{{ $member->student_id ?? '-' }}</div>
                <div class="text-muted small mt-2">Email</div>
                <div>{{ $member->email }}</div>
                <div class="text-muted small mt-2">Phone</div>
                <div>{{ $member->phone ?: '-' }}</div>
            </div></div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Account</div>
                <div>
                    @if ($member->trashed())
                        <span class="badge text-bg-secondary">Deactivated</span>
                    @elseif ($member->isApproved())
                        <span class="badge text-bg-success">Approved</span>
                    @else
                        <span class="badge text-bg-warning">Pending Approval</span>
                    @endif
                </div>
                <div class="text-muted small mt-2">Joined</div>
                <div>{{ $member->created_at?->format('d M Y') ?? '-' }}</div>
                <div class="text-muted small mt-2">Approved</div>
                <div>{{ $member->approved_at?->format('d M Y') ?? 'Not yet approved' }}</div>
            </div></div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Current Membership</div>
                <div class="fw-semibold">{{ $member->activeMembership?->tier?->name ?? 'None' }}</div>
                <div class="text-muted small mt-2">Status</div>
                <div>{{ ucfirst($member->activeMembership?->status ?? 'none') }}</div>
                <div class="text-muted small mt-2">Renewal / Expiry</div>
                <div>{{ $member->activeMembership?->expires_at?->format('d M Y') ?? 'No renewal date' }}</div>
            </div></div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Books Currently Out</div>
                <div class="fs-4 fw-semibold">{{ $activeLoanCount }}</div>
                <div class="text-muted small mt-2">Overdue</div>
                <div class="{{ $overdueLoanCount > 0 ? 'text-danger fw-semibold' : '' }}">{{ $overdueLoanCount }}</div>
                <div class="text-muted small mt-2">Unpaid Fines</div>
                <div class="{{ (float) $unpaidFineTotal > 0 ? 'text-danger fw-semibold' : '' }}">
                    Tk {{ number_format((float) $unpaidFineTotal, 2) }}
                </div>
                @if ($pendingLostBookCount > 0)
                    <div class="mt-2"><span class="badge text-bg-danger">{{ $pendingLostBookCount }} unresolved lost book case{{ $pendingLostBookCount === 1 ? '' : 's' }}</span></div>
                @endif
            </div></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold">Books Currently Out and Due</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Copy</th>
                        <th>Due Date</th>
                        <th>Due Status</th>
                        <th>Fine</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dueLoans as $loan)
                        @php($isOverdue = $loan->status === 'overdue' || ($loan->status === 'active' && $loan->due_at->lt(today())))
                        <tr class="{{ $isOverdue ? 'table-danger' : '' }}">
                            <td>{{ $loan->bookCopy->book?->title ?? 'Book no longer in catalog' }}</td>
                            <td><code>{{ $loan->bookCopy->copy_code }}</code></td>
                            <td>{{ $loan->due_at->format('d M Y') }}</td>
                            <td>
                                @if ($isOverdue)
                                    <span class="badge text-bg-danger">Overdue</span>
                                @elseif ($loan->due_at->isToday())
                                    <span class="badge text-bg-warning">Due today</span>
                                @else
                                    <span class="badge text-bg-primary">Not yet due</span>
                                @endif
                            </td>
                            <td>
                                @if ($loan->fine)
                                    Tk {{ number_format((float) $loan->fine->amount, 2) }}
                                    <div><span class="small text-capitalize">{{ $loan->fine->status }}</span></div>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">This member has no books currently checked out.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold">Lost Book Cases</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Reported</th>
                        <th>Status</th>
                        <th>Resolution</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lostBooks as $lostBook)
                        <tr>
                            <td>{{ $lostBook->bookCopy?->book?->title ?? 'Book no longer in catalog' }}</td>
                            <td>{{ $lostBook->created_at?->format('d M Y') ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $lostBook->status === 'resolved' ? 'text-bg-success' : ($lostBook->status === 'awaiting_payment' ? 'text-bg-danger' : 'text-bg-warning') }} text-capitalize">
                                    {{ str_replace('_', ' ', $lostBook->status) }}
                                </span>
                            </td>
                            <td>{{ $lostBook->resolution_type ? ucfirst($lostBook->resolution_type) : '-' }}</td>
                            <td>{{ $lostBook->total_payable !== null ? 'Tk '.number_format((float) $lostBook->total_payable, 2) : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">This member has no lost book cases.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold">Book History and Due Details</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Copy</th>
                        <th>Issued</th>
                        <th>Due</th>
                        <th>Returned</th>
                        <th>Status</th>
                        <th>Fine</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loans as $loan)
                        @php($isOverdue = $loan->status === 'overdue' || ($loan->status === 'active' && $loan->due_at->lt(today())))
                        <tr class="{{ $isOverdue ? 'table-danger' : '' }}">
                            <td>{{ $loan->bookCopy->book?->title ?? 'Book no longer in catalog' }}</td>
                            <td><code>{{ $loan->bookCopy->copy_code }}</code></td>
                            <td>{{ $loan->issued_at->format('d M Y') }}</td>
                            <td>
                                {{ $loan->due_at->format('d M Y') }}
                                @if ($isOverdue)
                                    <div><span class="badge text-bg-danger">Overdue</span></div>
                                @elseif ($loan->status === 'active' && $loan->due_at->isToday())
                                    <div><span class="badge text-bg-warning">Due today</span></div>
                                @endif
                            </td>
                            <td>{{ $loan->returned_at?->format('d M Y') ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $isOverdue ? 'text-bg-danger' : ($loan->status === 'active' ? 'text-bg-primary' : ($loan->status === 'returned' ? 'text-bg-success' : 'text-bg-secondary')) }} text-capitalize">
                                    {{ $loan->status }}
                                </span>
                            </td>
                            <td>
                                @if ($loan->fine)
                                    Tk {{ number_format((float) $loan->fine->amount, 2) }}
                                    <div><span class="small text-capitalize">{{ $loan->fine->status }}</span></div>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">This member has no borrowing history.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body border-top">{{ $loans->links() }}</div>
    </div>
@endsection
