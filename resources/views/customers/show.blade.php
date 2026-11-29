@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Customer Details</h2>
            <p class="text-muted">View customer profile information.</p>
        </div>
        <a href="{{ route('customers.index') }}" class="btn btn-secondary">Back to Customers</a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">{{ $customer->name }}</h4>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <tr><th style="width:35%">Customer ID</th><td>{{ $customer->id }}</td></tr>
                    <tr><th>Phone</th><td>{{ $customer->phone ?? '-' }}</td></tr>
                    <tr><th>Email</th><td>{{ $customer->email ?? '-' }}</td></tr>
                    <tr><th>Customer Type</th><td>{{ $customer->customer_type }}</td></tr>
                    <tr><th>TIN</th><td>{{ $customer->tin ?? '-' }}</td></tr>
                    <tr><th>BRN</th><td>{{ $customer->brn ?? '-' }}</td></tr>
                    <tr><th>Credit Limit</th><td>RM {{ number_format((float) $customer->credit_limit, 2) }}</td></tr>
                    <tr><th>Current Debt</th><td>RM {{ number_format((float) $customer->current_debt, 2) }}</td></tr>
                    <tr><th>Loyalty Points</th><td>{{ number_format($customer->loyalty_points) }} points</td></tr>
                    <tr>
                        <th>Status</th>
                        <td><span class="badge bg-{{ $customer->status === 'ACTIVE' ? 'success' : 'danger' }}">{{ $customer->status }}</span></td>
                    </tr>
                    <tr><th>Registered Date</th><td>{{ $customer->created_at?->format('d M Y') ?? '-' }}</td></tr>
                </table>
            </div>

            @if(auth()->user()->role === 'OWNER' && $customer->status === 'ACTIVE')
                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-warning">Edit Customer</a>
            @endif
        </div>
    </div>
</div>
@endsection
