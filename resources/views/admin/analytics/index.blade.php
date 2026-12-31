@extends('layouts.app')

@section('title', 'Demand Analytics')

@section('content')

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Most Borrowed Titles</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            @forelse ($mostBorrowed as $book)
                                <tr>
                                    <td>{{ $book->title }}</td>
                                    <td class="text-end text-muted">{{ $book->loans_count }} loans</td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">No loan history yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Most Reserved Titles</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            @forelse ($mostReserved as $book)
                                <tr>
                                    <td>{{ $book->title }}</td>
                                    <td class="text-end text-muted">{{ $book->reservations_count }} reservations</td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">No reservation history yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Least Used Titles</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            @forelse ($leastUsed as $book)
                                <tr>
                                    <td>{{ $book->title }}</td>
                                    <td class="text-end text-muted">{{ $book->loans_count }} loans</td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">No books in the catalog yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-muted">Candidates for weeding, relocation, or promotion.</div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Purchase Recommendations</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            @forelse ($purchaseRecommendations as $book)
                                <tr>
                                    <td>{{ $book->title }}</td>
                                    <td class="text-end text-danger">{{ $book->waiting_count }} waiting, 0 available</td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">No titles currently oversubscribed.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-muted">Every copy is out and members are waiting - consider buying more.</div>
            </div>
        </div>
    </div>
@endsection
