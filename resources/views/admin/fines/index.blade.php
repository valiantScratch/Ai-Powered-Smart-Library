@extends('layouts.app')

@section('title', 'Fines')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card text-bg-danger h-100">
                <div class="card-body">
                    <div class="small text-uppercase">Outstanding</div>
                    <div class="fs-4 fw-bold">{{ number_format((float) $outstandingTotal, 2) }} Tk</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card text-bg-success h-100">
                <div class="card-body">
                    <div class="small text-uppercase">Collected</div>
                    <div class="fs-4 fw-bold">{{ number_format((float) $collectedTotal, 2) }} Tk</div>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i>
        Members pay unpaid fines online. For a finalized fine, admins may adjust its amount or waive it;
        both actions require a reason and are recorded in the audit log. Paid fines cannot be changed.
    </div>

    <ul class="nav nav-pills mb-3">
        @foreach (['unpaid' => 'Unpaid', 'paid' => 'Paid', 'waived' => 'Waived', 'all' => 'All'] as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.fines.index', ['status' => $key]) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Book</th>
                        <th>Days Late</th>
                        <th class="text-end">Amount</th>
                        <th>Status</th>
                        <th>Settlement</th>
                        <th>Admin actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fines as $fine)
                        <tr>
                            <td>
                                @if ($fine->user)
                                    {{ $fine->user->name }}
                                    @if ($fine->user->trashed())
                                        <span class="badge text-bg-secondary">Deactivated</span>
                                    @endif
                                @else
                                    <span class="text-muted">Deleted member #{{ $fine->user_id }}</span>
                                @endif
                            </td>
                            <td>{{ $fine->loan->bookCopy->book->title }}</td>
                            <td>{{ $fine->days_late }}</td>
                            <td class="text-end">{{ number_format((float) $fine->amount, 2) }} Tk</td>
                            <td>
                                <span class="badge bg-{{ match($fine->status) { 'unpaid' => 'danger', 'paid' => 'success', 'waived' => 'secondary', default => 'dark' } }} text-capitalize">
                                    {{ $fine->status }}
                                </span>
                            </td>
                            <td class="text-muted small">
                                @if ($fine->status === 'paid')
                                    {{ $fine->paid_at?->format('d M Y, H:i') ?? '-' }}
                                @elseif ($fine->status === 'waived')
                                    Waived by {{ $fine->waivedBy?->name ?? 'staff' }}
                                @else
                                    -
                                @endif
                                @if ($fine->notes)
                                    <div>{{ $fine->notes }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($fine->status === 'unpaid' && $fine->loan->status === 'returned' && $fine->loan->returned_at)
                                    <details>
                                        <summary class="btn btn-sm btn-outline-primary">Manage</summary>
                                        <div class="border rounded p-2 mt-2 text-start" style="min-width: 250px;">
                                            <form action="{{ route('admin.fines.update', $fine) }}" method="POST" class="mb-3">
                                                @csrf
                                                @method('PATCH')
                                                <label class="form-label small">Adjust amount (Tk)</label>
                                                <input type="number" name="amount" min="0.01" max="999999.99" step="0.01"
                                                       value="{{ $fine->amount }}" class="form-control form-control-sm mb-2" required>
                                                <label class="form-label small">Reason</label>
                                                <input type="text" name="reason" maxlength="160" class="form-control form-control-sm mb-2" required>
                                                <button class="btn btn-sm btn-primary w-100">Save amount</button>
                                            </form>
                                            <hr>
                                            <form action="{{ route('admin.fines.waive', $fine) }}" method="POST"
                                                  onsubmit="return confirm('Waive this fine? The member will no longer owe it.');">
                                                @csrf
                                                <label class="form-label small">Waiver reason</label>
                                                <input type="text" name="reason" maxlength="160" class="form-control form-control-sm mb-2" required>
                                                <button class="btn btn-sm btn-outline-danger w-100">Waive fine</button>
                                            </form>
                                        </div>
                                    </details>
                                @elseif ($fine->status === 'unpaid')
                                    <span class="small text-muted">Available after the book is returned</span>
                                @else
                                    <span class="small text-muted">No changes</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No fines found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $fines->links() }}</div>
@endsection
