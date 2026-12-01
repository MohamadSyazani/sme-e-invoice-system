@extends('layouts.admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-0">Issue LHDN Credit / Debit / Refund Note</h4>
        <small class="text-muted">Linked to Parent E-Invoice #{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }} ({{ $order->lhdn_uuid }})</small>
    </div>
    <a href="{{ route('invoice.show', $order->id) }}" class="btn btn-light border text-secondary fw-semibold">
        <i class="bi bi-arrow-left me-1"></i> Back to Invoice
    </a>
</div>

@if(session('error'))
    <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <i class="bi bi-exclamation-circle-fill me-1"></i> {{ session('error') }}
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

<div class="card p-4">
    <form action="{{ route('invoice.adjust.store', $order->id) }}" method="POST">
        @csrf

        <div class="row g-3 mb-3">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">LHDN Document Type</label>
                <select name="document_type_code" class="form-select" required>
                    <option value="02" {{ old('document_type_code', '02') === '02' ? 'selected' : '' }}>02 — Credit Note (Return / Price Reduction)</option>
                    <option value="03" {{ old('document_type_code') === '03' ? 'selected' : '' }}>03 — Debit Note (Additional Charge)</option>
                    <option value="04" {{ old('document_type_code') === '04' ? 'selected' : '' }}>04 — Refund Note (Cash/Online Refund)</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Flat Adjustment Amount (RM, optional if using lines)</label>
                <input type="number" step="0.01" min="0.01" name="adjustment_amount" class="form-control" value="{{ old('adjustment_amount') }}" placeholder="Leave blank if specifying line quantities">
                <small class="text-muted">Max for Credit/Refund: RM {{ number_format((float) $order->total_amount, 2) }}</small>
            </div>
            <div class="col-md-3 d-flex align-items-center pt-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="restore_stock" value="1" id="restoreStockCheck" {{ old('restore_stock', '1') ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="restoreStockCheck">
                        Restore returned stock (02 / 04)
                    </label>
                </div>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-semibold">Adjustment Reason</label>
            <textarea name="adjustment_reason" class="form-control" rows="2" placeholder="e.g. Returned damaged cement bags or agreed post-invoice price adjustment" required minlength="5">{{ old('adjustment_reason') }}</textarea>
        </div>

        <h6 class="fw-bold mb-2">Line Item Return / Adjustment Quantities (Optional)</h6>
        <div class="table-responsive mb-4">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Hardware Item</th>
                        <th class="text-center">Original Qty</th>
                        <th class="text-end">Unit Price (RM)</th>
                        <th class="text-center" style="width: 160px;">Adjust Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $idx => $item)
                        <tr>
                            <td class="fw-semibold small">
                                {{ $item->product->name ?? 'Hardware Item' }}
                                <input type="hidden" name="lines[{{ $idx }}][order_item_id]" value="{{ $item->id }}">
                            </td>
                            <td class="text-center">{{ $item->quantity }} {{ $item->unit_sold }}</td>
                            <td class="text-end">RM {{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="text-center">
                                <input type="number" name="lines[{{ $idx }}][quantity]" class="form-control form-control-sm text-center" min="0" value="{{ old("lines.{$idx}.quantity", 0) }}">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('invoice.show', $order->id) }}" class="btn btn-light border px-4">Cancel</a>
            <button type="submit" class="btn btn-primary fw-bold px-4">
                <i class="bi bi-send-check me-1"></i> Issue & Validate Adjustment Note
            </button>
        </div>
    </form>
</div>
@endsection
