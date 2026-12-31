@extends('layouts.app')

@section('title', 'Membership Tiers')

@section('content')

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Tier</th>
                    <th>Max Books</th>
                    <th>Loan Period (days)</th>
                    <th>Price</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tiers as $tier)
                    <tr>
                        <td>{{ $tier->name }}</td>
                        <td>{{ $tier->max_books }}</td>
                        <td>{{ $tier->loan_period_days }}</td>
                        <td>{{ $tier->price !== null ? number_format($tier->price, 2).' Tk' : '-' }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.membership-tiers.edit', $tier) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
