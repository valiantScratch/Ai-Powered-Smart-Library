@extends('layouts.app')

@section('title', $book->title)

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h2 class="mb-0">{{ $book->title }}</h2>
            <p class="text-muted mb-0">by {{ $book->author }} &middot; {{ $book->genre }} &middot; ISBN {{ $book->isbn }}</p>
        </div>
        <div>
            <a href="{{ route('admin.books.edit', $book) }}" class="btn btn-outline-secondary">Edit</a>
            <form action="{{ route('admin.books.destroy', $book) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this title from the catalog?');">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger">Delete</button>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-8">
            <p>{{ $book->description ?: 'No description provided.' }}</p>
            <p class="mb-0"><strong>Publisher:</strong> {{ $book->publisher ?: '-' }}</p>
            <p class="mb-0"><strong>Published:</strong> {{ $book->published_year ?: '-' }}</p>
            <p class="mb-0"><strong>Market Price:</strong> {{ number_format($book->market_price, 2) }} Tk</p>
        </div>
        <div class="col-md-4">
            <div class="card text-bg-light">
                <div class="card-body">
                    <div class="fs-4 fw-bold">{{ $book->availableCopiesCount() }} / {{ $book->copies->count() }}</div>
                    <div>Copies Available</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Physical Copies</span>
            <form action="{{ route('admin.books.copies.store', $book) }}" method="POST" class="d-flex gap-2">
                @csrf
                <input type="number" name="quantity" min="1" max="50" value="1" class="form-control form-control-sm" style="width: 80px;">
                <button class="btn btn-sm btn-primary">Add Copies</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Copy Code</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($book->copies as $copy)
                        <tr>
                            <td><code>{{ $copy->copy_code }}</code></td>
                            <td>
                                <span class="badge bg-{{ match($copy->status) {
                                    'available' => 'success',
                                    'on_loan' => 'primary',
                                    'reserved' => 'info',
                                    'lost' => 'danger',
                                    'damaged', 'withdrawn' => 'secondary',
                                    default => 'secondary',
                                } }} text-capitalize">{{ str_replace('_', ' ', $copy->status) }}</span>
                            </td>
                            <td class="text-end">
                                @if (in_array($copy->status, ['available', 'damaged', 'withdrawn']))
                                    <form action="{{ route('admin.books.copies.update', [$book, $copy]) }}" method="POST" class="d-inline">
                                        @csrf @method('PATCH')
                                        <select name="status" class="form-select form-select-sm d-inline-block" style="width: auto;" onchange="this.form.submit()">
                                            <option value="available" @selected($copy->status === 'available')>Available</option>
                                            <option value="damaged" @selected($copy->status === 'damaged')>Damaged</option>
                                            <option value="withdrawn" @selected($copy->status === 'withdrawn')>Withdrawn</option>
                                        </select>
                                    </form>
                                    @if ($copy->status === 'available')
                                        <form action="{{ route('admin.books.copies.destroy', [$book, $copy]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this copy?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endif
                                @else
                                    <span class="text-muted small">Managed by circulation</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No copies yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <a href="{{ route('admin.books.index') }}" class="btn btn-outline-secondary">&larr; Back to Books</a>
@endsection
