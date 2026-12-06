@extends('layouts.admin')

@section('content')
@include('partials.module-tabs', ['module' => 'orders'])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 d-print-none">
    <div>
        <h4 class="fw-bold mb-0">Daily POS & E-Invoice Issuance Summary Report</h4>
        <small class="text-muted">Transaction totals, SST collected, and MyInvois lifecycle status breakdown</small>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('orders.index') }}" class="btn btn-light border text-secondary fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Order Ledger
        </a>
        <a href="{{ route('orders.report', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-light border text-dark fw-semibold">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
        <button type="button" class="btn btn-primary fw-bold" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i> Print Report
        </button>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card p-3 mb-4 d-print-none">
    <form method="GET" action="{{ route('orders.report') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Date From</label>
            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $filters['date_from'] }}">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Date To</label>
            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $filters['date_to'] }}">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1 fw-bold">Apply Filter</button>
            <a href="{{ route('orders.report') }}" class="btn btn-sm btn-light border">Reset</a>
        </div>
    </form>
</div>

<!-- KPI Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Total Orders</small>
            <h4 class="fw-bold mb-0 mt-1">{{ $totalOrders }}</h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Active Sales (Excl. Cancelled)</small>
            <h4 class="fw-bold mb-0 mt-1 text-primary">RM {{ number_format($totalSales, 2) }}</h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">SST Collected (Excl. Cancelled)</small>
            <h4 class="fw-bold mb-0 mt-1 text-success">RM {{ number_format($totalSstCollected, 2) }}</h4>
        </div>
    </div>
</div>

<!-- Status Breakdown -->
<div class="card p-3 mb-4">
    <div class="px-2 pb-2 mb-2 border-bottom">
        <h6 class="fw-bold mb-0">MyInvois Status Breakdown</h6>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">LHDN Status</th>
                    <th class="text-center">Document Count</th>
                    <th class="text-end pe-3">Total Value (RM)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($statusBreakdown as $status => $metrics)
                    <tr>
                        <td class="ps-3 fw-bold small">{{ $status }}</td>
                        <td class="text-center fw-semibold">{{ $metrics['count'] }}</td>
                        <td class="text-end pe-3 fw-bold">RM {{ number_format($metrics['amount'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Filtered Transactions Table -->
<div class="card p-3">
    <div class="px-2 pb-2 mb-2 border-bottom">
        <h6 class="fw-bold mb-0">Issued Documents</h6>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Order ID</th>
                    <th>Date</th>
                    <th>Buyer</th>
                    <th>Status</th>
                    <th class="text-end">SST (RM)</th>
                    <th class="text-end pe-3">Grand Total (RM)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td class="ps-3 fw-bold">#{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</td>
                        <td class="small text-muted">{{ $order->created_at ? $order->created_at->format('d M Y, h:i A') : '-' }}</td>
                        <td class="small fw-semibold">{{ $order->customer->name ?? 'Walk-in Customer' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $order->lhdn_status }}</span></td>
                        <td class="text-end small">RM {{ number_format((float) $order->tax_amount, 2) }}</td>
                        <td class="text-end pe-3 fw-bold text-primary">RM {{ number_format((float) $order->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted small">No transactions found in the selected date range.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
