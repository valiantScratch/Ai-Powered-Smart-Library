@extends('layouts.app')

@section('title', $book->title)

@section('content')
    <div class="row g-4 mb-4">
        <div class="col-md-4 col-lg-3">
            @if ($book->cover_image_path)
                <img src="{{ asset('storage/'.$book->cover_image_path) }}"
                     class="img-fluid rounded shadow-sm w-100 book-detail-cover" alt="Cover of {{ $book->title }}">
            @else
                <div class="book-detail-cover catalog-cover-placeholder rounded shadow-sm">
                    <i class="bi bi-book-half" aria-hidden="true"></i>
                    <span>{{ $book->title }}</span>
                </div>
            @endif
        </div>
        <div class="col-md-8 col-lg-9">
            @if ($book->genre)<span class="badge rounded-pill text-bg-light mb-2">{{ $book->genre }}</span>@endif
            <h1 class="mb-1">{{ $book->title }}</h1>
            <h5 class="text-muted mb-3">by {{ $book->author }}</h5>
            <p class="text-muted">{{ $book->description ?: 'No description available.' }}</p>

            <div class="row g-2 text-center small mb-3">
                <div class="col-6 col-lg-3"><div class="border rounded p-2 h-100"><strong class="d-block">Publisher</strong>{{ $book->publisher ?: '-' }}</div></div>
                <div class="col-6 col-lg-3"><div class="border rounded p-2 h-100"><strong class="d-block">Published</strong>{{ $book->published_year ?: '-' }}</div></div>
                <div class="col-6 col-lg-3"><div class="border rounded p-2 h-100"><strong class="d-block">ISBN</strong>{{ $book->isbn }}</div></div>
                <div class="col-6 col-lg-3"><div class="border rounded p-2 h-100"><strong class="d-block">Community rating</strong>
                    @if ($book->averageRating())<span class="text-warning"><i class="bi bi-star-fill"></i> {{ number_format($book->averageRating(), 1) }}</span>@else No ratings yet @endif
                </div></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Reader reviews</span>
                    @if($book->averageRating()) <span class="text-warning">{{ number_format($book->averageRating(), 1) }} <i class="bi bi-star-fill"></i></span> @endif
                </div>
                <div class="card-body">
                    @forelse ($book->reviews as $review)
                        <div class="mb-3 border-bottom pb-2">
                            <strong>{{ $review->user->name }}</strong>
                            <span class="text-warning">
                                @for ($i = 0; $i < $review->rating; $i++)<i class="bi bi-star-fill"></i>@endfor
                            </span>
                            @auth
                                @if (auth()->user()->isAdmin())
                                    <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" class="d-inline float-end"
                                          onsubmit="return confirm('Delete this review? This cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </form>
                                @endif
                            @endauth
                            @if ($review->comment)<p class="mb-0 mt-1">{{ $review->comment }}</p>@endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">No reviews yet. Members can review after a librarian verifies their book return.</p>
                    @endforelse

                    @auth
                        @can('create', [\App\Models\Review::class, $book])
                            <hr>
                            <h6>Leave a Review</h6>
                            <form action="{{ route('member.reviews.store', $book) }}" method="POST">
                                @csrf
                                <div class="mb-2">
                                    <select name="rating" class="form-select form-select-sm w-auto d-inline-block" required>
                                        <option value="">Rating</option>
                                        @for ($i = 5; $i >= 1; $i--)
                                            <option value="{{ $i }}">{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <textarea name="comment" class="form-control form-control-sm" rows="3" maxlength="1000" placeholder="What did you think? (optional)"></textarea>
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary">Submit Review</button>
                            </form>
                        @endcan
                    @endauth
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="fs-3 fw-bold mb-1">
                        {{ $book->availableCopiesCount() }} / {{ $book->copies->count() }}
                    </div>
                    <div class="text-muted mb-3">Copies Available</div>

                    {{-- Reservation panel: always shows the member a meaningful state -
                         their own request/queue spot, or a "Reserve This Book" button.
                         Requests go to a librarian for approval (see the admin
                         Reservations page); on approval a copy is either held for
                         pickup immediately or the member joins the FIFO queue. --}}
                    @if (auth()->user()->isMember())
                        @if ($myReservation)
                            @if ($myReservation->status === 'pending')
                                <div class="alert alert-warning small mb-2">
                                    <i class="bi bi-clock-history"></i> Your reservation request is
                                    <strong>awaiting librarian approval</strong>. It expires at
                                    <strong>{{ $myReservation->approvalDeadlineForRequester()?->format('d M Y H:i') }}</strong>
                                    if not approved. Track it in <a href="{{ route('member.reservations.index') }}">My Reservations</a>.
                                </div>
                            @elseif ($myReservation->status === 'ready')
                                <div class="alert alert-info small mb-2">
                                    <i class="bi bi-check-circle"></i> A copy is being <strong>held for you</strong>!
                                    Collect it at the desk before
                                    <strong>{{ $myReservation->pickupDeadlineForRequester()?->format('d M Y H:i') }}</strong>.
                                </div>
                            @else
                                <div class="alert alert-secondary small mb-2">
                                    <i class="bi bi-hourglass-split"></i> You're in the waiting queue for this title.
                                </div>
                            @endif
                            <form action="{{ route('member.reservations.destroy', $myReservation) }}" method="POST"
                                  onsubmit="return confirm('Cancel your reservation for this book?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Cancel My Reservation</button>
                            </form>
                        @else
                            @if (! $hasActiveMembership)
                                <div class="alert alert-warning small mb-0">
                                    You need an active membership to reserve a book.
                                </div>
                            @elseif ($currentBookCommitments >= $currentBorrowLimit)
                                <div class="alert alert-warning small mb-0">
                                    Your <strong>{{ $currentMembershipTierName }}</strong> membership allows up to
                                    <strong>{{ $currentBorrowLimit }} books</strong> at a time. You currently have
                                    {{ $currentBookCommitments }} active loans or reservations. Return a book or cancel
                                    an active reservation before requesting another.
                                </div>
                            @else
                                <form action="{{ route('member.reservations.store', $book) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="client_timezone" id="reservation-client-timezone">
                                    <button type="submit" class="btn btn-primary w-100">Reserve This Book</button>
                                </form>
                                <div class="form-text">
                                    @if ($book->availableCopiesCount() > 0)
                                        A librarian will approve your request and hold a copy for you
                                        (you can also just borrow at the desk right away).
                                    @else
                                        All copies are out. Once approved you'll join the waiting queue
                                        ({{ $activeQueue }} of 3 slots taken) and pick it up by the next local 8:00 PM
                                        when a copy frees up.
                                    @endif
                                </div>
                            @endif
                        @endif
                    @else
                        {{-- Admins get a shortcut to manage this title instead of a reserve button. --}}
                        <a href="{{ route('admin.books.show', $book) }}" class="btn btn-outline-primary w-100">
                            Manage This Book
                        </a>
                        @if ($activeQueue > 0)
                            <div class="form-text">{{ $activeQueue }} member(s) currently in the reservation queue.</div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    <a href="{{ route('catalog.index') }}" class="btn btn-outline-secondary">&larr; Back to Catalog</a>
@endsection

@push('scripts')
    <script>
        (() => {
            const timezoneField = document.getElementById('reservation-client-timezone');
            if (timezoneField && typeof Intl !== 'undefined') {
                timezoneField.value = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            }
        })();
    </script>
@endpush
