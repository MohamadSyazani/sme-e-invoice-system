@extends('layouts.admin')

@section('content')
@include('partials.module-tabs', ['module' => 'orders'])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-0">Monthly Consolidated E-Invoice Batcher</h4>
        <small class="text-muted">Bundle eligible walk-in POS receipts under General Public TIN (<code>EI00000000010</code>) & Classification Code <code>004</code></small>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-light border text-secondary fw-semibold">
        <i class="bi bi-arrow-left me-1"></i> Dashboard
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <i class="bi bi-exclamation-circle-fill me-1"></i> {{ session('error') }}
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
    </div>
@endif

@php
    $deadlineAlertClass = match($deadlineStatus['tone'] ?? 'info') {
        'danger' => 'alert-danger',
        'warning' => 'alert-warning',
        default => 'alert-info',
    };
    $deadlineBadgeClass = match($deadlineStatus['tone'] ?? 'info') {
        'danger' => 'bg-danger text-white',
        'warning' => 'bg-warning text-dark',
        default => 'bg-primary text-white',
    };
@endphp
<div class="alert {{ $deadlineAlertClass }} border-0 rounded-4 shadow-sm py-3 px-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="fw-bold small d-flex align-items-center gap-2">
                <i class="bi bi-calendar-check-fill"></i>
                <span>LHDN 7-Day Monthly Consolidation Deadline ({{ $deadlineStatus['period_label'] }})</span>
            </div>
            <small class="d-block mt-1">
                Malaysian LHDN requires consolidated e-Invoices for {{ $deadlineStatus['period_label'] }} to be submitted within the first 7 calendar days of the following month (Deadline: <strong>{{ $deadlineStatus['deadline_label'] }}</strong>, MYT).
            </small>
        </div>
        <span class="badge {{ $deadlineBadgeClass }} rounded-pill px-3 py-2 fw-bold">
            {{ $deadlineStatus['badge_label'] }}
        </span>
    </div>
</div>

<!-- Period Selector & Submit Card -->
<div class="card p-4 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-5">
            <form method="GET" action="{{ route('consolidation.index') }}" class="d-flex gap-2 align-items-end">
                <div class="flex-grow-1">
                    <label class="form-label small fw-semibold">Target Consolidation Period (YYYY-MM)</label>
                    <input type="month" name="period" class="form-control" value="{{ $period }}" required>
                </div>
                <button type="submit" class="btn btn-light border fw-semibold">Preview</button>
            </form>
        </div>

        <div class="col-md-7 d-flex flex-wrap justify-content-md-end align-items-center gap-3">
            <div class="text-md-end small">
                <div class="text-muted">Eligible Receipts ({{ $period }})</div>
                <div class="fw-bold fs-5 text-primary">{{ $eligibleOrders->count() }} receipts • RM {{ number_format($eligibleGrand, 2) }}</div>
                <small class="text-muted">Subtotal RM {{ number_format($eligibleSubtotal, 2) }} + SST RM {{ number_format($eligibleTax, 2) }}</small>
            </div>

            <form method="POST" action="{{ route('consolidation.submit') }}">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
                <button type="submit" class="btn btn-primary fw-bold px-4 py-2" {{ $eligibleOrders->isEmpty() ? 'disabled' : '' }}>
                    <i class="bi bi-cloud-check me-1"></i> Submit Monthly Batch
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Eligible Receipts Preview -->
<div class="card p-3 mb-4">
    <div class="px-2 pb-2 mb-2 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Eligible Un-Invoiced Receipts for {{ $period }}</h6>
        <small class="text-muted">Excludes cancelled, invalid, and self-service claimed receipts</small>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Receipt #</th>
                    <th>Date</th>
                    <th>Cashier</th>
                    <th class="text-end">Subtotal (RM)</th>
                    <th class="text-end">SST (RM)</th>
                    <th class="text-end pe-3">Grand Total (RM)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($eligibleOrders as $order)
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('invoice.show', $order->id) }}" class="fw-bold text-decoration-none">
                                #{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}
                            </a>
                        </td>
                        <td class="small text-muted">{{ $order->created_at->format('d M Y, h:i A') }}</td>
                        <td class="small">{{ $order->user->name ?? 'N/A' }}</td>
                        <td class="text-end small">RM {{ number_format(((float) $order->subtotal) > 0 ? (float) $order->subtotal : (float) $order->total_amount, 2) }}</td>
                        <td class="text-end small">RM {{ number_format((float) $order->tax_amount, 2) }}</td>
                        <td class="text-end pe-3 fw-bold text-primary">RM {{ number_format((float) $order->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted small">No eligible pending receipts for {{ $period }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Submitted Consolidated Batches History -->
<div class="card p-3">
    <div class="px-2 pb-2 mb-2 border-bottom">
        <h6 class="fw-bold mb-0">Submitted Consolidated E-Invoice Batches</h6>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Period</th>
                    <th>Batch UIN & MyInvois UUID</th>
                    <th>Buyer TIN / Class</th>
                    <th class="text-center">Receipts</th>
                    <th class="text-end">Grand Total (RM)</th>
                    <th class="text-end pe-3">UBL 2.1 Export</th>
                </tr>
            </thead>
            <tbody>
                @forelse($batches as $batch)
                    <tr>
                        <td class="ps-3 fw-bold">{{ $batch->batch_period }}</td>
                        <td>
                            <div class="fw-bold small">{{ $batch->batch_uin }}</div>
                            <small class="text-muted"><code>{{ $batch->lhdn_uuid }}</code></small>
                        </td>
                        <td class="small">
                            <code>{{ $batch->buyer_tin }}</code> • Class <code>{{ $batch->classification_code }}</code>
                        </td>
                        <td class="text-center fw-bold">{{ $batch->receipt_count }}</td>
                        <td class="text-end fw-bold text-primary">RM {{ number_format((float) $batch->total_grand, 2) }}</td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="{{ route('consolidation.ubl', ['batch' => $batch->id, 'format' => 'json']) }}" class="btn btn-sm btn-light border fw-semibold">
                                <i class="bi bi-filetype-json me-1"></i>JSON
                            </a>
                            <a href="{{ route('consolidation.ubl', ['batch' => $batch->id, 'format' => 'xml']) }}" class="btn btn-sm btn-light border fw-semibold ms-1">
                                <i class="bi bi-filetype-xml me-1"></i>XML
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted small">No consolidated batches submitted yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
