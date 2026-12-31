@extends('layouts.app')

@section('title', 'Assign Membership')

@section('content')
    <h2 class="mb-4">Assign Membership &mdash; {{ $user->name }}</h2>

    @if ($user->activeMembership)
        <div class="alert alert-info">
            Currently on the <strong>{{ $user->activeMembership->tier->name }}</strong> plan.
            @if ($user->activeMembership->expires_at)
                Renewal date: {{ $user->activeMembership->expires_at->format('d M Y') }}.
            @else
                This plan has no expiry date.
            @endif
            Submitting below will replace it with a new membership period.
        </div>
    @endif

    <div class="card" style="max-width: 500px;">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.memberships.store', $user) }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Tier</label>
                    <select name="membership_tier_id" class="form-select @error('membership_tier_id') is-invalid @enderror" required>
                        <option value="">-- Select a tier --</option>
                        @foreach ($tiers as $tier)
                            <option value="{{ $tier->id }}" @selected(old('membership_tier_id') == $tier->id)>
                                {{ $tier->name }} &mdash; {{ $tier->max_books }} books, {{ $tier->loan_period_days }} days per loan
                            </option>
                        @endforeach
                    </select>
                    @error('membership_tier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Duration (months)</label>
                    <input type="number" name="months" class="form-control @error('months') is-invalid @enderror" value="{{ old('months', 12) }}" min="1" max="36" required>
                    @error('months') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('admin.memberships.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
@endsection
