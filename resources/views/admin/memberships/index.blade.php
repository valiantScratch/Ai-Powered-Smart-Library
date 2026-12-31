@extends('layouts.app')

@section('title', 'Members')

@section('content')
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i>
        New registrations need approval before members can log in. Verify each member's Student ID, then approve the account.
    </div>

    <form method="GET" class="mb-3">
        <div class="input-group" style="max-width: 400px;">
            <input type="text" name="q" class="form-control" placeholder="Search name, email or Student ID..." value="{{ $q }}">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Student ID</th>
                    <th>Email</th>
                    <th>Current Tier</th>
                    <th>Renewal Due</th>
                    <th>Account</th>
                    <th>Membership</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($members as $member)
                    <tr class="{{ $member->trashed() ? 'table-secondary' : '' }}">
                        <td>
                            <a href="{{ route('admin.members.show', $member) }}" class="fw-semibold text-decoration-none">
                                {{ $member->name }}
                            </a>
                            @if ($member->trashed())
                                <span class="badge bg-dark ms-1">Deactivated</span>
                            @endif
                        </td>
                        <td>{{ $member->student_id ?? '-' }}</td>
                        <td>{{ $member->email }}</td>
                        <td>{{ $member->activeMembership?->tier?->name ?? '-' }}</td>
                        <td>
                            @if ($member->activeMembership?->expires_at)
                                @php
                                    $renewalDate = $member->activeMembership->expires_at;
                                    $isActivePlan = $member->activeMembership->status === 'active';
                                @endphp
                                {{ $renewalDate->format('d M Y') }}
                                @if ($isActivePlan && $renewalDate->isPast())
                                    <span class="badge text-bg-danger">overdue</span>
                                @elseif ($isActivePlan && $renewalDate->lte(now()->addDays(7)))
                                    <span class="badge text-bg-warning">due soon</span>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if ($member->isApproved())
                                <span class="badge text-bg-success">Approved</span>
                            @else
                                <span class="badge text-bg-warning">Pending Approval</span>
                            @endif
                        </td>
                        <td>
                            @if ($member->activeMembership)
                                <span class="badge bg-{{ $member->activeMembership->status === 'active' ? 'success' : 'secondary' }} text-capitalize">
                                    {{ $member->activeMembership->status }}
                                </span>
                            @else
                                <span class="badge bg-warning text-dark">None</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($member->trashed())
                                <form action="{{ route('admin.members.reactivate', $member->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Reactivate</button>
                                </form>
                                <form action="{{ route('admin.members.permanently-delete', $member->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Permanently delete {{ $member->name }} and erase their account, loans, fines, reservations, lost-book cases, reviews, and payment records? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger">Delete Permanently</button>
                                </form>
                            @else
                                <a href="{{ route('admin.members.profile.edit', $member) }}" class="btn btn-sm btn-outline-secondary">
                                    Edit Profile
                                </a>
                                @if (! $member->isApproved())
                                    <form action="{{ route('admin.members.approve', $member) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-success">Approve Account</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.memberships.create', $member) }}" class="btn btn-sm btn-outline-primary">
                                    {{ $member->activeMembership ? 'Renew / Change Tier' : 'Assign Membership' }}
                                </a>
                                @if ($member->activeMembership && $member->activeMembership->status === 'active')
                                    <form action="{{ route('admin.memberships.cancel', $member->activeMembership) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Cancel {{ $member->name }}\'s membership? They will not be able to borrow until a new one is assigned.');">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning">Cancel Membership</button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.members.deactivate', $member) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Deactivate {{ $member->name }}\'s account? They will no longer be able to log in.');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Deactivate</button>
                                </form>
                                <form action="{{ route('admin.members.permanently-delete', $member) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Permanently delete {{ $member->name }} and erase their account, loans, fines, reservations, lost-book cases, reviews, and payment records? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger">Delete Permanently</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $members->links() }}
@endsection
