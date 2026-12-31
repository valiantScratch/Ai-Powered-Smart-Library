@extends('layouts.app')

@section('title', 'My Books')

@section('content')

    @php($reviewFormShownBookIds = $reviewedBookIds)

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Issued</th>
                    <th>Due</th>
                    <th>Returned</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($loans as $loan)
                    <tr class="{{ $loan->status === 'active' && $loan->isOverdue() ? 'table-danger' : '' }}">
                        <td><a href="{{ route('catalog.show', $loan->bookCopy->book) }}">{{ $loan->bookCopy->book->title }}</a></td>
                        <td>{{ $loan->issued_at->format('d M Y') }}</td>
                        <td>{{ $loan->due_at->format('d M Y') }}</td>
                        <td>{{ $loan->returned_at?->format('d M Y') ?? '-' }}</td>
                        <td><span class="badge bg-secondary text-capitalize">{{ $loan->status }}</span></td>
                        <td class="text-end">
                            @if ($loan->status === 'active')
                                @if ($loan->handover_requested_at)
                                    <span class="badge text-bg-info">Handover awaiting verification</span>
                                @else
                                    <form action="{{ route('member.loans.handover', $loan) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary"
                                                onclick="return confirm('Confirm that you have handed this book to the library desk?');">
                                            Hand Over Book
                                        </button>
                                    </form>
                                @endif
                            @endif
                            @if ($loan->status === 'active' && ! $loan->handover_requested_at)
                                <form action="{{ route('member.lost-books.store', $loan) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Report this book as lost? Please only do this if you have genuinely lost the physical copy.');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Report Lost</button>
                                </form>
                            @endif
                            @if ($loan->status === 'returned' && $loan->returned_at)
                                @php($reviewBook = $loan->bookCopy->book)
                                @if (in_array($reviewBook->id, $reviewedBookIds))
                                    <span class="badge text-bg-success">Reviewed</span>
                                @elseif (! in_array($reviewBook->id, $reviewFormShownBookIds))
                                    @php($reviewFormShownBookIds[] = $reviewBook->id)
                                    <details class="text-start mt-2" @if ($errors->has('rating') || $errors->has('comment')) open @endif>
                                        <summary class="btn btn-sm btn-outline-primary">Write a Review</summary>
                                        <form action="{{ route('member.reviews.store', $reviewBook) }}" method="POST" class="mt-2">
                                            @csrf
                                            <label for="rating-{{ $loan->id }}" class="form-label small mb-1">Rating</label>
                                            <select id="rating-{{ $loan->id }}" name="rating"
                                                    class="form-select form-select-sm mb-2 @error('rating') is-invalid @enderror" required>
                                                <option value="">Choose a rating</option>
                                                @for ($rating = 5; $rating >= 1; $rating--)
                                                    <option value="{{ $rating }}" @selected((int) old('rating') === $rating)>
                                                        {{ $rating }} star{{ $rating > 1 ? 's' : '' }}
                                                    </option>
                                                @endfor
                                            </select>
                                            @error('rating') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            <label for="comment-{{ $loan->id }}" class="form-label small mb-1">Comment (optional)</label>
                                            <textarea id="comment-{{ $loan->id }}" name="comment" rows="2" maxlength="1000"
                                                      class="form-control form-control-sm mb-2 @error('comment') is-invalid @enderror"
                                                      placeholder="Share your thoughts">{{ old('comment') }}</textarea>
                                            @error('comment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            <button type="submit" class="btn btn-sm btn-primary">Submit Review</button>
                                        </form>
                                    </details>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">You haven't borrowed any books yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $loans->links() }}
@endsection
