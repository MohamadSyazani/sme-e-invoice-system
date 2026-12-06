@extends('layouts.admin')

@section('content')
@include('partials.module-tabs', ['module' => 'customers'])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 d-print-none">
    <div>
        <h4 class="fw-bold mb-0">Buyer Tax Readiness, Credit Exposure & Loyalty Report</h4>
        <small class="text-muted">Module 3 compliance overview across {{ $totalActiveCustomers }} active buyers</small>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('customers.index') }}" class="btn btn-light border text-secondary fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Buyer Directory
        </a>
        <a href="{{ route('customers.report', ['export' => 'csv']) }}" class="btn btn-light border text-dark fw-semibold">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
        <button type="button" class="btn btn-primary fw-bold" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i> Print Report
        </button>
    </div>
</div>

<!-- 4 Summary KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Contractor Credit Utilization</small>
            <h4 class="fw-bold mb-0 mt-1 text-danger">{{ number_format($overallUtilizationPct, 1) }}%</h4>
            <small class="text-muted" style="font-size: 0.72rem;">
                RM {{ number_format($totalOutstandingHutang, 2) }} / RM {{ number_format($totalCreditLimit, 2) }} limit
            </small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">LHDN Tax Profile Readiness</small>
            <h4 class="fw-bold mb-0 mt-1 text-primary">{{ number_format($taxReadinessPct, 1) }}%</h4>
            <small class="text-muted" style="font-size: 0.72rem;">
                {{ $taxReadyCount }} complete • {{ $taxIncompleteCount }} incomplete
            </small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">High-Risk Contractors (&ge;80%)</small>
            <h4 class="fw-bold mb-0 mt-1 {{ $highRiskContractors->isNotEmpty() ? 'text-danger' : 'text-success' }}">
                {{ $highRiskContractors->count() }}
            </h4>
            <small class="text-muted" style="font-size: 0.72rem;">Accounts near credit cap</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Loyalty Redemption Liability</small>
            <h4 class="fw-bold mb-0 mt-1 text-warning">RM {{ number_format($totalLoyaltyLiabilityRm, 2) }}</h4>
            <small class="text-muted" style="font-size: 0.72rem;">{{ number_format($totalLoyaltyPoints) }} total points held</small>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- High-Risk Credit Exposure -->
    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <div class="px-2 pb-2 mb-2 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">High-Risk Contractor Credit Exposure (&ge;80%)</h6>
                <span class="badge bg-danger-subtle text-danger">{{ $highRiskContractors->count() }} flagged</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Contractor</th>
                            <th class="text-end">Debt (RM)</th>
                            <th class="text-end">Limit (RM)</th>
                            <th class="text-end pe-3">Usage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($highRiskContractors as $contractor)
                            @php $pct = round(($contractor->current_debt / $contractor->credit_limit) * 100, 1); @endphp
                            <tr>
                                <td class="ps-3 fw-bold small">{{ $contractor->name }}</td>
                                <td class="text-end text-danger fw-bold">{{ number_format((float) $contractor->current_debt, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $contractor->credit_limit, 2) }}</td>
                                <td class="text-end pe-3 fw-bold text-danger">{{ $pct }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-success small fw-semibold">No contractors above 80% credit utilization.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Loyal Customers -->
    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <div class="px-2 pb-2 mb-2 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Top Loyal Customers & Redemption Value</h6>
                <small class="text-muted">100 pts = RM 10.00</small>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Customer</th>
                            <th>Tier</th>
                            <th class="text-end">Points</th>
                            <th class="text-end pe-3">Redeemable (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topLoyalCustomers as $loyal)
                            <tr>
                                <td class="ps-3 fw-bold small">{{ $loyal->name }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $loyal->customer_type }}</span></td>
                                <td class="text-end fw-bold text-primary">{{ number_format($loyal->loyalty_points) }}</td>
                                <td class="text-end pe-3 fw-bold text-success">
                                    RM {{ number_format(floor($loyal->loyalty_points / 100) * 10, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted small">No customer loyalty points accumulated yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Incomplete Tax Profiles -->
<div class="card p-3">
    <div class="px-2 pb-2 mb-2 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Buyers With Incomplete LHDN Tax Profiles</h6>
        <small class="text-muted">{{ $taxIncompleteCount }} buyer(s) requiring TIN / ID / Address completion</small>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Customer / Company</th>
                    <th>Phone</th>
                    <th>TIN</th>
                    <th>ID Type / Value</th>
                    <th class="pe-3">Address Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($incompleteBuyers as $buyer)
                    <tr>
                        <td class="ps-3 fw-bold small">{{ $buyer->name }}</td>
                        <td class="small">{{ $buyer->phone }}</td>
                        <td><code>{{ $buyer->lhdn_tin ?: 'MISSING' }}</code></td>
                        <td class="small">{{ ($buyer->id_type && $buyer->id_value) ? "{$buyer->id_type}: {$buyer->id_value}" : 'MISSING' }}</td>
                        <td class="pe-3 small text-muted">
                            {{ ($buyer->address_line && $buyer->postcode && $buyer->city && $buyer->state_code) ? 'Address OK' : 'Address Incomplete' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-success small fw-semibold">All active buyers have complete LHDN tax profiles!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
