@extends('layouts.admin')

@section('content')
@include('partials.module-tabs', ['module' => 'settings'])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-0">Supplier LHDN E-Invoice Config & Simulator</h4>
        <small class="text-muted">Manage Malaysian supplier tax identity (MSIC 47520) and Local MyInvois Simulator controls</small>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-light border text-secondary fw-semibold">
        <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="alert alert-info border-0 rounded-4 shadow-sm small mb-4">
    <i class="bi bi-cpu-fill me-2"></i>
    <strong>Local MyInvois Simulator Mode:</strong> All LHDN MyInvois validation, UUID issuance, and error simulations run 100% locally in Laravel without external LHDN Sandbox credentials.
</div>

<form action="{{ route('settings.supplier.update') }}" method="POST">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card p-4 mb-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">
                    <i class="bi bi-building-check text-primary me-2"></i>1. Supplier Tax Identity
                </h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Registered Company / Store Name</label>
                    <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $profile->company_name) }}" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">LHDN TIN</label>
                        <input type="text" name="lhdn_tin" class="form-control text-uppercase" value="{{ old('lhdn_tin', $profile->lhdn_tin) }}" placeholder="e.g. C2584910200" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">BRN / SSM No.</label>
                        <input type="text" name="brn_ssm" class="form-control" value="{{ old('brn_ssm', $profile->brn_ssm) }}" placeholder="e.g. 202401012345" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">SST Reg No. (Optional)</label>
                        <input type="text" name="sst_reg_no" class="form-control" value="{{ old('sst_reg_no', $profile->sst_reg_no) }}" placeholder="Leave blank if non-SST">
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">5-Digit MSIC Code</label>
                        <input type="text" name="msic_code" class="form-control" value="{{ old('msic_code', $profile->msic_code) }}" maxlength="5" placeholder="47520" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Business Activity Description</label>
                        <input type="text" name="business_activity" class="form-control" value="{{ old('business_activity', $profile->business_activity) }}" required>
                    </div>
                </div>
            </div>

            <div class="card p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">
                    <i class="bi bi-geo-alt text-primary me-2"></i>2. Business Address & Contact
                </h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Street Address</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address', $profile->address) }}" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Postcode</label>
                        <input type="text" name="postcode" class="form-control" value="{{ old('postcode', $profile->postcode) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">City</label>
                        <input type="text" name="city" class="form-control" value="{{ old('city', $profile->city) }}" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">LHDN State Code</label>
                        <select name="state_code" class="form-select" required>
                            @foreach($stateOptions as $code => $label)
                                <option value="{{ $code }}" {{ old('state_code', $profile->state_code) === $code ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Store Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $profile->phone) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Notification Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $profile->email) }}" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card p-4 mb-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">
                    <i class="bi bi-sliders text-primary me-2"></i>3. Tax & Issuance Defaults
                </h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Default SST Rate (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="default_sst_rate" class="form-control" value="{{ old('default_sst_rate', number_format((float) $profile->default_sst_rate, 2, '.', '')) }}" required>
                    <small class="text-muted">Set to 0.00 if your SME hardware store is below the SST threshold.</small>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold">Auto E-Invoice Threshold (RM)</label>
                    <input type="number" step="0.01" min="0" name="einvoice_auto_threshold" class="form-control" value="{{ old('einvoice_auto_threshold', number_format((float) $profile->einvoice_auto_threshold, 2, '.', '')) }}" required>
                    <small class="text-muted">Orders at or above this RM amount automatically trigger an individual LHDN E-Invoice.</small>
                </div>
            </div>

            <div class="card p-4 border border-warning-subtle">
                <h6 class="fw-bold mb-2 text-dark">
                    <i class="bi bi-bug-fill text-warning me-2"></i>4. Local MyInvois Demo Simulator Controls
                </h6>
                <p class="text-muted small mb-3">
                    Toggle this option during Workshop II evaluation to simulate an LHDN rejection response (`INVALID`) and demonstrate error correction & resubmission.
                </p>

                <div class="form-check form-switch mb-3 p-3 rounded-3 bg-light" style="padding-left: 3rem !important;">
                    <input class="form-check-input" type="checkbox" role="switch" id="simulateErrorToggle" name="simulate_validation_error" value="1"
                           {{ old('simulate_validation_error', $profile->simulate_validation_error) ? 'checked' : '' }}
                           onchange="toggleSimulatedErrorSelect()">
                    <label class="form-check-label fw-bold small text-dark" for="simulateErrorToggle">
                        Simulate Validation Error on Next Submission
                    </label>
                </div>

                <div id="simulatedErrorGroup" class="mb-3 {{ old('simulate_validation_error', $profile->simulate_validation_error) ? '' : 'd-none' }}">
                    <label class="form-label small fw-semibold">Simulated LHDN Error Code</label>
                    <select name="simulated_error_code" id="simulatedErrorCodeSelect" class="form-select">
                        <option value="">-- Select Error Code --</option>
                        @foreach($errorCodeOptions as $code => $desc)
                            <option value="{{ $code }}" {{ old('simulated_error_code', $profile->simulated_error_code) === $code ? 'selected' : '' }}>
                                {{ $desc }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                    <i class="bi bi-check2-circle me-1"></i> Save Supplier & Simulator Config
                </button>
            </div>
        </div>
    </div>
</form>

<script>
    function toggleSimulatedErrorSelect() {
        const checked = document.getElementById('simulateErrorToggle').checked;
        const group = document.getElementById('simulatedErrorGroup');
        const select = document.getElementById('simulatedErrorCodeSelect');
        group.classList.toggle('d-none', !checked);
        select.required = checked;
        if (checked && !select.value) {
            select.value = 'ERR_INVALID_BUYER_TIN';
        }
    }
    document.addEventListener('DOMContentLoaded', toggleSimulatedErrorSelect);
</script>
@endsection
