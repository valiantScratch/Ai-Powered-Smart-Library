{{--
    Reusable "Recommended for You" strip, powered by
    App\Services\RecommendationService (content-based genre/author
    matching against the member's borrow history, falling back to overall
    popularity for members with no history yet). Expects a $recommendations
    collection of Book models.
--}}
@if ($recommendations->isNotEmpty())
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-stars"></i> Recommended for You</div>
        <div class="card-body">
            <div class="row g-3">
                @foreach ($recommendations as $book)
                    <div class="col-md-4 col-lg-2">
                        <a href="{{ route('catalog.show', $book) }}" class="text-decoration-none text-body">
                            <div class="border rounded p-2 h-100">
                                <div class="fw-semibold small">{{ $book->title }}</div>
                                <div class="text-muted small">{{ $book->author }}</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
