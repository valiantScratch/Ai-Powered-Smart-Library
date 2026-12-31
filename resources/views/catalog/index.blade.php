@extends('layouts.app')

@section('title', 'Catalog')

@section('content')

    <div class="mb-4">
        <h1 class="h2 mb-1">Explore the catalog</h1>
        <p class="text-muted mb-0">Find your next read from the library collection.</p>
    </div>

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6">
            <input type="text" name="q" class="form-control" placeholder="Search by title, author, or genre..." value="{{ $q }}">
        </div>
        <div class="col-md-4">
            <select name="genre" class="form-select">
                <option value="">All genres</option>
                @foreach ($genres as $g)
                    @if ($g)
                        <option value="{{ $g }}" @selected($genre === $g)>{{ $g }}</option>
                    @endif
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Search</button>
        </div>
    </form>

    <div class="row g-4">
        @forelse ($books as $book)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="card catalog-book-card h-100 border-0 shadow-sm">
                    <a href="{{ route('catalog.show', $book) }}" class="catalog-cover-link">
                        @if ($book->cover_image_path)
                            <img src="{{ asset('storage/'.$book->cover_image_path) }}"
                                 class="catalog-cover" alt="Cover of {{ $book->title }}">
                        @else
                            <div class="catalog-cover catalog-cover-placeholder" aria-label="No cover available">
                                <i class="bi bi-book-half" aria-hidden="true"></i>
                                <span>{{ $book->title }}</span>
                            </div>
                        @endif
                    </a>
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between gap-2 align-items-start mb-2">
                            @if ($book->genre)
                                <span class="badge rounded-pill text-bg-light">{{ $book->genre }}</span>
                            @endif
                            @if ($book->reviews_avg_rating)
                                <span class="small text-nowrap text-warning"><i class="bi bi-star-fill"></i> {{ number_format($book->reviews_avg_rating, 1) }}</span>
                            @endif
                        </div>
                        <h2 class="h5 card-title mb-1">{{ $book->title }}</h2>
                        <p class="card-subtitle text-muted small mb-2">by {{ $book->author }}</p>
                        <p class="small text-muted catalog-description mb-3">{{ $book->description ?: 'Description coming soon.' }}</p>
                        <div class="mb-3">
                            @if ($book->available_copies_count > 0)
                                <span class="badge text-bg-success">{{ $book->available_copies_count }} available</span>
                            @else
                                <span class="badge text-bg-secondary">Currently unavailable</span>
                            @endif
                        </div>
                        <a href="{{ route('catalog.show', $book) }}" class="btn btn-outline-primary mt-auto">View Details</a>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-muted">No books matched your search.</p>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $books->links() }}
    </div>
@endsection
