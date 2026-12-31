@extends('layouts.app')

@section('title', 'Issue a Book')

@section('content')
    <h2 class="mb-4">Issue a Book</h2>

    <div class="card" style="max-width: 600px;">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.loans.store') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Member</label>
                    <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                        <option value="">-- Select a member --</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected(old('user_id') == $member->id)>
                                {{ $member->name }} ({{ $member->email }}) &mdash; {{ $member->active_loans_count }}/{{ $member->currentBorrowLimit() }} borrowed
                                @if ($member->pending_lost_books_count > 0)
                                    &mdash; {{ $member->pending_lost_books_count }} unresolved lost book case{{ $member->pending_lost_books_count === 1 ? '' : 's' }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Unresolved lost-book cases are shown beside the member's name and should be checked before issuing another book.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Book (only titles with available copies are listed)</label>
                    <select name="book_id" class="form-select @error('book_id') is-invalid @enderror" required>
                        <option value="">-- Select a book --</option>
                        @foreach ($books as $book)
                            <option value="{{ $book->id }}" @selected(old('book_id') == $book->id)>
                                {{ $book->title }} by {{ $book->author }} ({{ $book->available_copies_count }} available)
                            </option>
                        @endforeach
                    </select>
                    @error('book_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-text mb-3">
                    The system automatically checks the member's active membership, borrowing limit
                    based on the membership tier, and picks the next available physical copy.
                </div>

                <button type="submit" class="btn btn-primary">Issue Book</button>
                <a href="{{ route('admin.loans.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
@endsection
