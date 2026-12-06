@extends('layouts.admin')

@section('content')
<style>
    .section-step-badge {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background-color: #E0F2FE;
        color: #0284C7;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.82rem;
    }

    .form-section-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0F172A;
        margin: 0;
    }

    .bulk-sub-panel {
        background-color: #F8FAFC;
        border: 1px solid #EEF2F6;
        border-radius: 18px;
        padding: 1.35rem;
    }

    .floor-lock-hint {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.74rem;
        font-weight: 600;
        color: #B45309;
        background-color: #FEF3C7;
        padding: 0.2rem 0.6rem;
        border-radius: 6px;
        margin-top: 0.4rem;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Edit Hardware SKU: {{ $product->name }}</h4>
        <small class="text-muted">Update SKU classification, SST tax treatment, pricing floor, and bulk conversion</small>
    </div>
    <a href="{{ route('products.index') }}" class="btn btn-light border text-secondary fw-semibold">
        <i class="bi bi-arrow-left me-1"></i> Back to Inventory
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card p-4">
    <form action="{{ route('products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <!-- Section 1 -->
        <div class="d-flex align-items-center gap-2 pb-2 mb-3 border-bottom">
            <span class="section-step-badge">1</span>
            <h6 class="form-section-title">Core SKU Identification & LHDN Tax Classification</h6>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Product Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Category</label>
                <input type="text" name="category" class="form-control" value="{{ old('category', $product->category) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">SKU Code</label>
                <input type="text" name="sku" class="form-control" value="{{ old('sku', $product->sku) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">LHDN Class Code</label>
                @php $selectedClass = old('lhdn_class_code', $product->lhdn_class_code ?? '022'); @endphp
                <select name="lhdn_class_code" class="form-select" required>
                    @foreach($lhdnClassOptions as $code => $label)
                        <option value="{{ $code }}" {{ $selectedClass == $code ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                    @if(!array_key_exists($selectedClass, $lhdnClassOptions))
                        <option value="{{ $selectedClass }}" selected>{{ $selectedClass }} - Custom</option>
                    @endif
                </select>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">SST Tax Treatment</label>
                @php $selectedSst = old('sst_type', $product->sst_type ?? 'NONE'); @endphp
                <select name="sst_type" id="sst_type_select" class="form-select" onchange="toggleSstFields()">
                    <option value="NONE" {{ $selectedSst === 'NONE' ? 'selected' : '' }}>NONE (Non-SST / Standard)</option>
                    <option value="SALES_TAX" {{ $selectedSst === 'SALES_TAX' ? 'selected' : '' }}>SALES_TAX (Taxable %)</option>
                    <option value="EXEMPT" {{ $selectedSst === 'EXEMPT' ? 'selected' : '' }}>EXEMPT (SST Exempted)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">SST Rate (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="sst_rate" id="sst_rate_input" class="form-control" value="{{ old('sst_rate', number_format((float) ($product->sst_rate ?? 0), 2, '.', '')) }}">
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">SST Exemption Reason (Required if Exempt)</label>
                <input type="text" name="sst_exemption_reason" id="sst_exemption_input" class="form-control" value="{{ old('sst_exemption_reason', $product->sst_exemption_reason) }}" placeholder="e.g. Building material exemption schedule">
            </div>
        </div>

        <!-- Section 2 -->
        <div class="d-flex align-items-center gap-2 pb-2 mb-3 border-bottom">
            <span class="section-step-badge">2</span>
            <h6 class="form-section-title">Pricing, Cost & Floor-Margin Setup</h6>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Base Unit Type</label>
                <select name="unit_type" class="form-select" required>
                    @foreach(['PIECE', 'BAG', 'KG', 'METER', 'BOX', 'TIN', 'ROLL', 'SET'] as $unit)
                        <option value="{{ $unit }}" {{ old('unit_type', $product->unit_type) == $unit ? 'selected' : '' }}>{{ $unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Supplier Cost Price (RM)</label>
                <input type="number" step="0.01" name="supplier_cost_price" id="supplier_cost_input" class="form-control" required value="{{ old('supplier_cost_price', number_format((float) $product->supplier_cost_price, 2, '.', '')) }}" oninput="updateFloorPreview()">
                <div class="floor-lock-hint">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span id="floor_lock_preview">POS Floor Lock (+8%): RM 0.00</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Retail Selling Price (RM)</label>
                <input type="number" step="0.01" name="retail_selling_price" class="form-control" required value="{{ old('retail_selling_price', number_format((float) $product->retail_selling_price, 2, '.', '')) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">On-Hand Base Stock</label>
                <input type="number" name="stock_quantity" class="form-control" required value="{{ old('stock_quantity', $product->stock_quantity) }}">
            </div>
        </div>

        <!-- Section 3 -->
        <div class="d-flex align-items-center gap-2 pb-2 mb-3 border-bottom">
            <span class="section-step-badge">3</span>
            <h6 class="form-section-title">Pecah Pukal (Bulk / Loose Conversion — Optional)</h6>
        </div>

        <div class="bulk-sub-panel mb-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Bulk Pack Unit Name</label>
                    <input type="text" name="bulk_unit_type" class="form-control bg-white" value="{{ old('bulk_unit_type', $product->bulk_unit_type) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Base Units per Bulk Pack</label>
                    <input type="number" name="bulk_conversion_rate" class="form-control bg-white" value="{{ old('bulk_conversion_rate', $product->bulk_conversion_rate) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Bulk Pack Selling Price (RM)</label>
                    <input type="number" step="0.01" name="bulk_selling_price" class="form-control bg-white" value="{{ old('bulk_selling_price', $product->bulk_selling_price) }}">
                </div>
            </div>
        </div>

        <!-- Section 4 -->
        <div class="d-flex align-items-center gap-2 pb-2 mb-3 border-bottom">
            <span class="section-step-badge">4</span>
            <h6 class="form-section-title">Stock Threshold, Product Photo & Notes</h6>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Low Stock Alert Threshold</label>
                <input type="number" name="low_stock_threshold" class="form-control" value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Replace Product Image (Manual Upload)</label>
                <input type="file" name="image" class="form-control" accept="image/*">
                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                    Upload a product photo or click Find Product Image to search and choose one. If left blank, a clean category icon is shown automatically.
                </small>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Internal Notes / Specs (Optional)</label>
                <input type="text" name="description" class="form-control" value="{{ old('description', $product->description) }}">
            </div>
        </div>

        @include('products.partials.image-picker', [
            'existingImagePath' => $product->image_path,
            'existingImageUrl' => $product->display_image_url,
            'hasLocalImage' => $product->hasLocalImage(),
        ])

        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
            <a href="{{ route('products.index') }}" class="btn btn-light border px-4">Cancel</a>
            <button type="submit" class="btn btn-primary px-5 fw-bold">
                <i class="bi bi-check2-circle me-1"></i> Save SKU Changes
            </button>
        </div>
    </form>
</div>

<script>
    function updateFloorPreview() {
        const cost = parseFloat(document.getElementById('supplier_cost_input').value);
        const label = document.getElementById('floor_lock_preview');
        if (!isNaN(cost) && cost > 0) {
            label.innerText = `POS Floor Lock (+8%): RM ${(cost * 1.08).toFixed(2)}`;
        } else {
            label.innerText = 'POS Floor Lock (+8%): RM 0.00';
        }
    }

    function toggleSstFields() {
        const type = document.getElementById('sst_type_select').value;
        const rateInput = document.getElementById('sst_rate_input');
        const exemptionInput = document.getElementById('sst_exemption_input');

        if (type === 'SALES_TAX') {
            rateInput.disabled = false;
            exemptionInput.disabled = true;
            exemptionInput.required = false;
        } else if (type === 'EXEMPT') {
            rateInput.value = '0.00';
            rateInput.disabled = true;
            exemptionInput.disabled = false;
            exemptionInput.required = true;
        } else {
            rateInput.value = '0.00';
            rateInput.disabled = true;
            exemptionInput.disabled = true;
            exemptionInput.required = false;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        updateFloorPreview();
        toggleSstFields();
    });
</script>
@endsection
