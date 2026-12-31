@extends('layouts.app')

@section('title', 'Edit '.$tier->name.' Tier')

@section('content')
    <h2 class="mb-4">Edit {{ $tier->name }} Tier</h2>

    <div class="card" style="max-width: 500px;">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.membership-tiers.update', $tier) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Max Books a Member May Borrow</label>
                    <input type="number" name="max_books" class="form-control @error('max_books') is-invalid @enderror" value="{{ old('max_books', $tier->max_books) }}" required>
                    @error('max_books') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Loan Period (days)</label>
                    <input type="number" name="loan_period_days" class="form-control @error('loan_period_days') is-invalid @enderror" value="{{ old('loan_period_days', $tier->loan_period_days) }}" required>
                    @error('loan_period_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Price (Tk, optional)</label>
                    <input type="number" step="0.01" name="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $tier->price) }}">
                    @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('admin.membership-tiers.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
@endsection
