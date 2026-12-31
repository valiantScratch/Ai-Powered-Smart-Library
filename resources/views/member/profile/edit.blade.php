@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('member.profile.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label">Full Name</label>
                    <input id="name" name="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $user->name) }}" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', $user->email) }}" required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">Phone</label>
                    <input id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone', $user->phone) }}">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="student_id">Student ID</label>
                    <input id="student_id" class="form-control" value="{{ $user->student_id }}" readonly>
                    <div class="form-text">Your Student ID cannot be changed. Contact an administrator if it is incorrect.</div>
                </div>

                <button class="btn btn-primary" type="submit">Save Profile</button>
            </form>
        </div>
    </div>
@endsection
