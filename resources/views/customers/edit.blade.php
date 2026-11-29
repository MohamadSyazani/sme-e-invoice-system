@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h2 class="fw-bold">Edit Customer</h2>
        <p class="text-muted">Update customer information.</p>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Editing: {{ $customer->name }}</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('customers.update', $customer) }}" method="POST">
                @method('PUT')
                @include('customers.form')
            </form>
        </div>
    </div>
</div>
@endsection
