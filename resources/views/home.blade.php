@extends('layouts.app')

@section('title', 'Welcome')

@section('content')
    <div class="p-5 mb-4 bg-light rounded-3 text-center">
        <h1 class="display-5 fw-bold">AI-Powered Smart University Library</h1>
        <p class="col-lg-8 mx-auto fs-5">
            Automated book circulation, reservations, fines,
            demand analytics, and an AI librarian assistant - all in one place.
        </p>
        @guest
            <a href="{{ route('login') }}" class="btn btn-primary btn-lg me-2">Login</a>
            <a href="{{ route('register') }}" class="btn btn-outline-primary btn-lg">Register</a>
        @else
            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg">Go to Dashboard</a>
        @endguest
    </div>

    <div class="row g-4 text-center justify-content-center">
        <div class="col-md-3">
            <i class="bi bi-journal-bookmark fs-1 text-primary"></i>
            <h5 class="mt-2">Book Management</h5>
            <p class="text-muted small">Track titles and every physical copy in the collection.</p>
        </div>
{{--    <div class="col-md-3">
            <i class="bi bi-hourglass-split fs-1 text-primary"></i>
            <h5 class="mt-2">Reservation Queue</h5>
            <p class="text-muted small">Fair FIFO queueing with automatic pickup reminders.</p>
        
        </div> 
        --}}
        <div class="col-md-3">
            <i class="bi bi-robot fs-1 text-primary"></i>
            <h5 class="mt-2">AI Librarian</h5>
            <p class="text-muted small">Ask about due dates, fines, and recommendations any time.</p>
        </div>
    </div>
@endsection
