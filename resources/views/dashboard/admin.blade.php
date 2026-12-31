@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card text-bg-primary h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ $totalBooks }}</div>
                    <div>Book Titles</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-bg-success h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ $availableCopies }} / {{ $totalCopies }}</div>
                    <div>Copies Available</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-bg-info h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ $totalMembers }}</div>
                    <div>Registered Members</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-bg-warning h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ $activeLoans }}</div>
                    <div>Active Loans</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-bg-danger h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ $overdueLoans }}</div>
                    <div>Overdue Loans</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-bg-danger h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ number_format($unpaidFinesTotal, 2) }} Tk</div>
                    <div>Unpaid Fines</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-bg-secondary h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ $pendingLostBooks }}</div>
                    <div>Pending Lost Book Cases</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-bg-secondary h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ $waitingReservations }}</div>
                    <div>Members Waiting in Queues</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <a href="{{ route('admin.reservations.index', ['status' => 'pending']) }}" class="text-decoration-none">
                <div class="card text-bg-warning h-100">
                    <div class="card-body">
                        <div class="fs-3 fw-bold">{{ $pendingReservations }}</div>
                        <div>Reservation Requests Awaiting Approval</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="{{ route('admin.lost-books.index', ['status' => 'awaiting_payment']) }}" class="text-decoration-none">
                <div class="card text-bg-warning h-100">
                    <div class="card-body">
                        <div class="fs-3 fw-bold">{{ $lostBooksAwaitingPayment }}</div>
                        <div>Lost-Book Charges Awaiting Payment</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-bg-success h-100">
                <div class="card-body">
                    <div class="fs-3 fw-bold">{{ number_format((float) $collectedThisMonth, 0) }} Tk</div>
                    <div>Collected Online This Month</div>
                </div>
            </div>
        </div>
    </div>

    <p class="text-muted">
        All monetary transactions - memberships, fines and lost-book settlements - are processed
        online through the payment gateway. Every module is reachable from the sidebar on the left.
    </p>
@endsection
