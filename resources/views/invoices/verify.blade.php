@extends('layouts.app')

@section('content')
<div class="container px-3 py-4 py-md-5" style="max-width: 720px;">
    <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4 p-md-5">
        @php
            $statusColor = match($order->lhdn_status) {
                'VALID', 'VALIDATED' => 'success',
                'CANCELLED', 'INVALID' => 'danger',
                default => 'warning',
            };
        @endphp

        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 mb-4 border-bottom">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-2">LOCAL MYINVOIS SIMULATOR VERIFICATION</span>
                <h4 class="fw-bold mb-1">E-Invoice #{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</h4>
                <small class="text-muted">Issued {{ $order->created_at->format('d M Y, h:i A') }}</small>
            </div>
            <span class="badge bg-{{ $statusColor }}-subtle text-{{ $statusColor }} fs-6 px-3 py-2">
                {{ $order->lhdn_status }}
            </span>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light h-100">
                    <small class="text-muted text-uppercase d-block mb-1" style="font-size: 0.7rem;">Supplier</small>
                    <div class="fw-bold">{{ $supplier->company_name }}</div>
                    <small class="text-muted">TIN: <code>{{ $supplier->lhdn_tin }}</code> • MSIC: {{ $supplier->msic_code }}</small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light h-100">
                    <small class="text-muted text-uppercase d-block mb-1" style="font-size: 0.7rem;">Buyer (Masked for Privacy)</small>
                    <div class="fw-bold">{{ $maskedBuyerName }}</div>
                    <small class="text-muted">TIN: <code>{{ $maskedBuyerTin }}</code></small>
                </div>
            </div>
        </div>

        <div class="p-3 rounded-3 border mb-4 small">
            <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-1 py-1">
                <span class="text-muted">MyInvois UUID</span>
                <code class="text-break">{{ $order->lhdn_uuid }}</code>
            </div>
            @if($order->lhdn_long_id)
            <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-1 py-1">
                <span class="text-muted">Long ID</span>
                <span class="fw-semibold text-break">{{ $order->lhdn_long_id }}</span>
            </div>
            @endif
            @if($order->lhdn_validated_at)
            <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-1 py-1">
                <span class="text-muted">Validated Timestamp</span>
                <span class="fw-semibold">{{ $order->lhdn_validated_at->format('d M Y, h:i:s A') }}</span>
            </div>
            @endif
            @if($order->lhdn_cancelled_at)
            <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-1 py-1 text-danger">
                <span>Cancelled Timestamp</span>
                <span class="fw-semibold">{{ $order->lhdn_cancelled_at->format('d M Y, h:i:s A') }}</span>
            </div>
            @endif
        </div>

        <div class="p-3 rounded-3 bg-light">
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Subtotal</span>
                <span>RM {{ number_format(((float) $order->subtotal) > 0 ? (float) $order->subtotal : (float) $order->total_amount, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">SST Tax</span>
                <span>RM {{ number_format((float) $order->tax_amount, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between fw-bold fs-5 pt-2 border-top">
                <span>Grand Total</span>
                <span class="text-primary">RM {{ number_format((float) $order->total_amount, 2) }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
