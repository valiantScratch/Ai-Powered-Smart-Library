@extends('layouts.app')

@section('title', 'Manage Books')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Book Titles</h2>
        <a href="{{ route('admin.books.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Add Book
        </a>
    </div>

    <form method="GET" class="mb-3">
        <div class="input-group" style="max-width: 400px;">
            <input type="text" name="q" class="form-control" placeholder="Search title, author, genre..." value="{{ $q }}">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Genre</th>
                    <th>ISBN</th>
                    <th>Copies</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($books as $book)
                    <tr>
                        <td>{{ $book->title }}</td>
                        <td>{{ $book->author }}</td>
                        <td>{{ $book->genre }}</td>
                        <td><code>{{ $book->isbn }}</code></td>
                        <td>{{ $book->copies_count }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.books.show', $book) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            <a href="{{ route('admin.books.edit', $book) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No books found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $books->links() }}
@endsection
