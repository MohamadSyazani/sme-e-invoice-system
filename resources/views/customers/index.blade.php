@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Customer Management</h2>
            <p class="text-muted">Manage your shop customers and contractors.</p>
        </div>
        @if(auth()->user()->role === 'OWNER')
            <a href="{{ route('customers.create') }}" class="btn btn-primary">Add Customer</a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-3 mb-4">
        @foreach([
            ['Total Customers', $totalCustomers, 'primary'],
            ['Walk-In Customers', $totalWalkIn, 'info'],
            ['Contractors', $totalContractors, 'success'],
            ['Archived Customers', $totalArchived, 'danger']
        ] as [$label, $value, $color])
            <div class="col-md-3">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h6 class="text-muted">{{ $label }}</h6>
                        <h3 class="fw-bold text-{{ $color }}">{{ $value }}</h3>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="{{ route('customers.index') }}" method="GET">
                <div class="row g-2">
                    <div class="col-md-7">
                        <input type="text" name="search" class="form-control"
                               placeholder="Search name, phone, email, TIN or BRN..."
                               value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3">
                        <select name="customer_type" class="form-select">
                            <option value="">All Customer Types</option>
                            <option value="WALK_IN" @selected(request('customer_type') === 'WALK_IN')>Walk-In</option>
                            <option value="CONTRACTOR" @selected(request('customer_type') === 'CONTRACTOR')>Contractor</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3"><h5 class="mb-0">Customer List</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th><th>Customer Name</th><th>Phone</th>
                            <th>Type</th><th>Loyalty Points</th><th>Credit Limit</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td>{{ $customers->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $customer->name }}</td>
                            <td>{{ $customer->phone ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $customer->customer_type === 'CONTRACTOR' ? 'success' : 'primary' }}">
                                    {{ $customer->customer_type === 'CONTRACTOR' ? 'Contractor' : 'Walk-In' }}
                                </span>
                            </td>
                            <td>{{ number_format($customer->loyalty_points) }} pts</td>
                            <td>RM {{ number_format((float) $customer->credit_limit, 2) }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-info text-white">View</a>
                                @if(auth()->user()->role === 'OWNER')
                                    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-warning">Edit</a>
                                    @if($customer->customer_type !== 'WALK_IN')
                                        <form action="{{ route('customers.archive', $customer) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Archive this customer?')">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-danger" type="submit">Archive</button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No customers found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $customers->links() }}
        </div>
    </div>

    @if(auth()->user()->role === 'OWNER')
        <a href="{{ route('customers.archived') }}" class="btn btn-outline-secondary mt-3">View Archived Customers</a>
    @endif
</div>
@endsection
