@csrf

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Customer Name <span class="text-danger">*</span></label>
        <input type="text" name="name" required maxlength="255"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $customer->name ?? '') }}">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Phone Number</label>
        <input type="text" name="phone" maxlength="255" class="form-control"
               value="{{ old('phone', $customer->phone ?? '') }}">
    </div>

    <div class="col-md-6">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" maxlength="255" class="form-control"
               value="{{ old('email', $customer->email ?? '') }}">
        @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Customer Type <span class="text-danger">*</span></label>
        <select name="customer_type" id="customer_type" class="form-select" required>
            <option value="WALK_IN" @selected(old('customer_type', $customer->customer_type ?? 'WALK_IN') === 'WALK_IN')>Walk-In</option>
            <option value="CONTRACTOR" @selected(old('customer_type', $customer->customer_type ?? '') === 'CONTRACTOR')>Contractor</option>
        </select>
    </div>

    <div id="contractorFields" class="row g-3 mt-1">
        <div class="col-md-6">
            <label class="form-label">TIN Number <span class="text-danger">*</span></label>
            <input type="text" name="tin" id="tin" maxlength="255" class="form-control"
                   value="{{ old('tin', $customer->tin ?? '') }}">
            @error('tin') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label class="form-label">BRN Number <span class="text-danger">*</span></label>
            <input type="text" name="brn" id="brn" maxlength="255" class="form-control"
                   value="{{ old('brn', $customer->brn ?? '') }}">
            @error('brn') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="col-md-6">
        <label class="form-label">Credit Limit (RM)</label>
        <input type="number" name="credit_limit" min="0" step="0.01" class="form-control"
               value="{{ old('credit_limit', $customer->credit_limit ?? 0) }}">
        @error('credit_limit') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>
</div>

<div class="mt-4">
    <button type="submit" class="btn btn-primary">
        {{ isset($customer) ? 'Update Customer' : 'Save Customer' }}
    </button>
    <a href="{{ route('customers.index') }}" class="btn btn-secondary">Cancel</a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const customerType = document.getElementById('customer_type');
    const contractorFields = document.getElementById('contractorFields');
    const tin = document.getElementById('tin');
    const brn = document.getElementById('brn');

    function toggleContractorFields() {
        const isContractor = customerType.value === 'CONTRACTOR';
        contractorFields.style.display = isContractor ? 'flex' : 'none';
        tin.required = isContractor;
        brn.required = isContractor;

        if (!isContractor) {
            tin.value = '';
            brn.value = '';
        }
    }

    customerType.addEventListener('change', toggleContractorFields);
    toggleContractorFields();
});
</script>
