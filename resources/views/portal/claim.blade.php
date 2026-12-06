@extends('layouts.app')

@section('content')
<div class="container px-3 py-3 py-md-4" style="max-width: 780px;">
    <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4 p-md-5">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 mb-4 border-bottom">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-2">SELF-SERVICE LHDN E-INVOICE PORTAL</span>
                <h4 class="fw-bold mb-1">{{ $supplier->company_name }}</h4>
                <small class="text-muted">Receipt #{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }} • {{ $order->created_at->format('d M Y, h:i A') }}</small>
            </div>
            <div class="text-sm-end">
                <div class="small text-muted">Receipt Total</div>
                <div class="fs-4 fw-bold text-primary">RM {{ number_format((float) $order->total_amount, 2) }}</div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 rounded-4 small fw-semibold mb-3">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger border-0 rounded-4 small fw-semibold mb-3">
                <i class="bi bi-exclamation-circle-fill me-1"></i> {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-4 small fw-semibold mb-3">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($isAlreadyValidated)
            <div class="alert alert-success border-0 rounded-4 p-4 mb-0">
                <h6 class="fw-bold mb-1">Official E-Invoice Issued</h6>
                <p class="small mb-3">This receipt has already been validated in the local MyInvois simulator (UUID: <code>{{ $order->lhdn_uuid }}</code>).</p>
                <a href="{{ route('invoice.verify', ['uuid' => $order->lhdn_uuid]) }}" class="btn btn-success fw-bold btn-sm w-100 w-sm-auto">
                    View Public Verification Record
                </a>
            </div>
        @elseif($isBlocked)
            <div class="alert alert-warning border-0 rounded-4 p-4 mb-0">
                <h6 class="fw-bold mb-1">Claim Window Closed ({{ $order->lhdn_status }})</h6>
                <p class="small mb-0">This receipt has already been {{ strtolower($order->lhdn_status) }} and can no longer be claimed as an individual e-Invoice.</p>
            </div>
        @elseif($existingRequest && in_array($existingRequest->status, ['PENDING', 'APPROVED'], true))
            <div class="alert alert-info border-0 rounded-4 p-4 mb-0">
                <h6 class="fw-bold mb-1">Request Status: {{ $existingRequest->status }}</h6>
                <p class="small mb-1">Submitted for <strong>{{ $existingRequest->buyer_name }}</strong> (TIN: <code>{{ $existingRequest->buyer_tin }}</code>).</p>
                <p class="small text-muted mb-0">Our cashier/owner team will validate your details shortly.</p>
            </div>
        @else
            @if($existingRequest && $existingRequest->status === 'REJECTED')
                <div class="alert alert-danger border-0 rounded-4 small mb-3">
                    <strong>Previous request rejected:</strong> {{ $existingRequest->rejection_reason }}. Please correct your details and resubmit below.
                </div>
            @endif

            <form action="{{ route('portal.claim.store', ['token' => $order->claim_token]) }}" method="POST">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Buyer / Company Name</label>
                        <input type="text" name="buyer_name" class="form-control" value="{{ old('buyer_name') }}" placeholder="e.g. Ahmad Trading Sdn Bhd" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Malaysian LHDN TIN</label>
                        <input type="text" name="buyer_tin" class="form-control text-uppercase" value="{{ old('buyer_tin') }}" placeholder="e.g. C2584910200 or IG1234567890" required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">ID Type</label>
                        <select name="id_type" class="form-select" required>
                            @foreach($idTypeOptions as $type => $label)
                                <option value="{{ $type }}" {{ old('id_type', 'BRN') === $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">BRN / NRIC / Passport</label>
                        <input type="text" name="id_value" class="form-control" value="{{ old('id_value') }}" placeholder="12-digit BRN or NRIC" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Phone (Optional)</label>
                        <input type="text" name="buyer_phone" class="form-control" value="{{ old('buyer_phone') }}" placeholder="012-3456789">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Email (Optional)</label>
                        <input type="email" name="buyer_email" class="form-control" value="{{ old('buyer_email') }}" placeholder="accounts@company.my">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Billing Street Address</label>
                        <input type="text" name="buyer_address" class="form-control" value="{{ old('buyer_address') }}" placeholder="Lot & Street Name" required>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Postcode</label>
                        <input type="text" name="postcode" class="form-control" maxlength="5" value="{{ old('postcode') }}" placeholder="70450" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">City</label>
                        <input type="text" name="city" class="form-control" value="{{ old('city') }}" placeholder="Seremban" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">State</label>
                        <select name="state_code" class="form-select" required>
                            @foreach($stateOptions as $code => $label)
                                <option value="{{ $code }}" {{ old('state_code', '05') === $code ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                    Submit Individual E-Invoice Request
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
