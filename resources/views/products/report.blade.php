@extends('layouts.admin')

@section('content')
@include('partials.module-tabs', ['module' => 'inventory'])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 d-print-none">
    <div>
        <h4 class="fw-bold mb-0">Inventory Valuation & LHDN Tax Classification Report</h4>
        <small class="text-muted">Active hardware stock value, potential gross margin, reorder budget, and SST classification summary ({{ $activeSkuCount }} active SKUs)</small>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('products.index') }}" class="btn btn-light border text-secondary fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Inventory
        </a>
        <a href="{{ route('products.report', ['export' => 'csv']) }}" class="btn btn-light border text-dark fw-semibold">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
        <button type="button" class="btn btn-primary fw-bold" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i> Print Report
        </button>
    </div>
</div>

<!-- Valuation KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Total Cost Valuation</small>
            <h4 class="fw-bold mb-0 mt-1">RM {{ number_format($totalCostValuation, 2) }}</h4>
            <small class="text-muted" style="font-size: 0.72rem;">At Supplier Cost</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Total Retail Valuation</small>
            <h4 class="fw-bold mb-0 mt-1 text-primary">RM {{ number_format($totalRetailValuation, 2) }}</h4>
            <small class="text-muted" style="font-size: 0.72rem;">At Retail Price</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Potential Gross Margin</small>
            <h4 class="fw-bold mb-0 mt-1 text-success">RM {{ number_format($potentialGrossMargin, 2) }}</h4>
            <small class="text-muted" style="font-size: 0.72rem;">Retail minus Cost</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Est. Low-Stock Reorder Cost</small>
            <h4 class="fw-bold mb-0 mt-1 text-danger">RM {{ number_format($lowStockReorderCost, 2) }}</h4>
            <small class="text-muted" style="font-size: 0.72rem;">{{ $lowStockItems->count() }} SKUs below threshold</small>
        </div>
    </div>
</div>

<!-- Category Sales & Gross Margin % Breakdown -->
@php
    $catRows = $categoryPerformance['rows'] ?? [];
    $catPalette = ['#2563EB', '#10B981', '#F59E0B', '#F95738', '#8B5CF6', '#06B6D4', '#EC4899', '#64748B'];
    $catChartLabels = array_column($catRows, 'category');
    $catChartValues = array_column($catRows, 'revenue');
    $catChartColors = [];
    foreach ($catRows as $idx => $unused) {
        $catChartColors[] = $catPalette[$idx % count($catPalette)];
    }
@endphp
<div class="card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h6 class="fw-bold mb-0">Category Sales &amp; Gross Margin % Breakdown</h6>
            <small class="text-muted">Recognized sales revenue, locked COGS, and gross margin % per hardware category</small>
        </div>
        <span class="badge bg-light text-primary border fw-semibold">
            Overall Margin: {{ number_format((float) ($categoryPerformance['overall_margin_pct'] ?? 0), 1) }}%
        </span>
    </div>

    <div class="row g-4 align-items-center">
        <div class="col-lg-4">
            <div style="position: relative; max-width: 220px; height: 220px; margin: 0 auto;">
                <canvas id="categoryDoughnutChart"></canvas>
            </div>
            <div class="text-center mt-2 small text-muted">
                Total Category Revenue: <strong class="text-dark">RM {{ number_format((float) ($categoryPerformance['total_revenue'] ?? 0), 2) }}</strong>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Category</th>
                            <th class="text-center">Units Sold</th>
                            <th class="text-end">Revenue (RM)</th>
                            <th class="text-end">COGS (RM)</th>
                            <th class="text-end">Gross Profit (RM)</th>
                            <th class="text-end pe-3">Gross Margin %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($catRows as $idx => $catRow)
                            @php
                                $marginPct = (float) $catRow['gross_margin_pct'];
                                $marginBadge = $marginPct >= 30
                                    ? 'bg-success-subtle text-success'
                                    : ($marginPct >= 15 ? 'bg-primary-subtle text-primary' : 'bg-warning-subtle text-warning-emphasis');
                            @endphp
                            <tr>
                                <td class="ps-3 fw-bold">
                                    <span class="d-inline-block rounded-circle me-2" style="width: 9px; height: 9px; background-color: {{ $catChartColors[$idx] }};"></span>
                                    {{ $catRow['category'] }}
                                </td>
                                <td class="text-center">{{ number_format($catRow['units_sold']) }}</td>
                                <td class="text-end fw-semibold">RM {{ number_format($catRow['revenue'], 2) }}</td>
                                <td class="text-end text-muted">RM {{ number_format($catRow['cogs'], 2) }}</td>
                                <td class="text-end fw-bold text-success">RM {{ number_format($catRow['gross_profit'], 2) }}</td>
                                <td class="text-end pe-3">
                                    <span class="badge {{ $marginBadge }} fw-bold">{{ number_format($marginPct, 1) }}%</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted small">No completed hardware category sales recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- LHDN Classification & SST Breakdown -->
<div class="card p-3 mb-4">
    <div class="px-2 pb-2 mb-2 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">LHDN Classification & SST Tax Breakdown</h6>
        <small class="text-muted">Active Inventory SKUs</small>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">LHDN Class Code</th>
                    <th>SST Treatment</th>
                    <th class="text-end">SST Rate</th>
                    <th class="text-center">SKU Count</th>
                    <th class="text-center">Total Stock Units</th>
                    <th class="text-end">Cost Valuation (RM)</th>
                    <th class="text-end pe-3">Retail Valuation (RM)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($taxBreakdown as $group)
                    <tr>
                        <td class="ps-3 fw-bold"><code>{{ $group['lhdn_class_code'] }}</code></td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $group['sst_type'] }}</span>
                        </td>
                        <td class="text-end">{{ number_format($group['sst_rate'], 2) }}%</td>
                        <td class="text-center fw-semibold">{{ $group['sku_count'] }}</td>
                        <td class="text-center">{{ $group['total_units'] }}</td>
                        <td class="text-end">RM {{ number_format($group['cost_value'], 2) }}</td>
                        <td class="text-end pe-3 fw-bold text-primary">RM {{ number_format($group['retail_value'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted small">No active products available.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Low-Stock Reorder Cost Table -->
<div class="card p-3">
    <div class="px-2 pb-2 mb-2 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Low-Stock Reorder Estimation (Target: 2x Safety Threshold)</h6>
        <small class="text-muted">{{ $lowStockItems->count() }} item(s) requiring GRN replenishment</small>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">SKU / Product</th>
                    <th class="text-center">On-Hand</th>
                    <th class="text-center">Threshold</th>
                    <th class="text-center">Recommended Reorder</th>
                    <th class="text-end">Supplier Cost</th>
                    <th class="text-end pe-3">Estimated Reorder Cost</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lowStockItems as $entry)
                    @php $prod = $entry['product']; @endphp
                    <tr>
                        <td class="ps-3">
                            <div class="fw-bold small">{{ $prod->name }}</div>
                            <small class="text-muted">{{ $prod->sku }}</small>
                        </td>
                        <td class="text-center text-danger fw-bold">{{ $prod->stock_quantity }} {{ $prod->unit_type }}</td>
                        <td class="text-center">{{ $prod->low_stock_threshold }} {{ $prod->unit_type }}</td>
                        <td class="text-center fw-bold text-primary">+{{ $entry['reorder_qty'] }} {{ $prod->unit_type }}</td>
                        <td class="text-end">RM {{ number_format((float) $prod->supplier_cost_price, 2) }}</td>
                        <td class="text-end pe-3 fw-bold">RM {{ number_format($entry['reorder_cost'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-success small fw-semibold">All active hardware SKUs are above safety thresholds.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function initCategoryReportChart() {
    const canvas = document.getElementById('categoryDoughnutChart');
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    const labels = @json($catChartLabels);
    const values = @json($catChartValues);
    const colors = @json($catChartColors);
    const hasData = Array.isArray(labels) && labels.length > 0;

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: hasData ? labels : ['No Sales Yet'],
            datasets: [{
                data: hasData ? values : [1],
                backgroundColor: hasData ? colors : ['#E2E8F0'],
                borderWidth: 3,
                borderColor: '#FFFFFF',
                borderRadius: hasData ? 6 : 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
                legend: { display: false },
                tooltip: { enabled: hasData }
            }
        }
    });
})();
</script>
@endsection
