@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h2 class="fw-bold">Add New Customer</h2>
        <p class="text-muted">Register a Walk-In customer or Contractor.</p>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3"><h5 class="mb-0">Customer Information</h5></div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">Please check the customer information and try again.</div>
            @endif
            <form action="{{ route('customers.store') }}" method="POST">
                @include('customers.form')
            </form>
        </div>
    </div>
</div>
@endsection
