@extends('layouts.admin')

@section('content')
@php
    $requestedTab = (string) (request()->query('tab') ?: session('active_tab', 'overview'));
    if ($errors->hasAny(['category', 'amount', 'expense_date', 'description'])) {
        $requestedTab = 'expenses';
    }
    $activeTab = in_array($requestedTab, ['overview', 'expenses', 'esg'], true) ? $requestedTab : 'overview';

    $lhdnCompliance = $pnl['lhdn_compliance'] ?? [
        'total_non_cancelled' => 0,
        'compliant_count' => 0,
        'compliance_rate_pct' => 0.0,
        'cancelled_count' => 0,
        'invalid_count' => 0,
        'draft_count' => 0,
        'buckets' => [],
    ];
    $complianceBuckets = $lhdnCompliance['buckets'] ?? [];
    $invalidOrDraftStatus = (($lhdnCompliance['invalid_count'] ?? 0) > 0 && ($lhdnCompliance['draft_count'] ?? 0) > 0)
        ? 'NEEDS_ACTION'
        : (($lhdnCompliance['invalid_count'] ?? 0) > 0 ? 'INVALID' : 'DRAFT');

    $complianceRows = array_map(function (array $bucket) use ($invalidOrDraftStatus): array {
        $url = match($bucket['key']) {
            'validated' => route('orders.index', ['status' => 'VALID']),
            'consolidated' => route('orders.index', ['status' => 'CONSOLIDATED']),
            'pending_consolidation' => route('consolidation.index'),
            default => route('orders.index', ['status' => $invalidOrDraftStatus]),
        };

        return array_merge($bucket, ['url' => $url]);
    }, $complianceBuckets);

    $complianceChartPayload = [
        'labels' => array_column($complianceRows, 'label'),
        'counts' => array_column($complianceRows, 'count'),
        'colors' => array_column($complianceRows, 'color'),
        'total' => (int) ($lhdnCompliance['total_non_cancelled'] ?? 0),
    ];

    $periodPillLabel = (!empty($startDate) || !empty($endDate))
        ? (($startDate ?? 'Start') . ' – ' . ($endDate ?? 'Today'))
        : 'All Time';

    $hasPeriodFilter = !empty($startDate) || !empty($endDate);
@endphp

<style>
    /* Calm Dashboard Surface & Typography */
    .dashboard-filter-input {
        background-color: #FFFFFF !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 10px !important;
        padding: 0.35rem 0.6rem !important;
        font-size: 0.8rem !important;
    }

    /* Single Slim Alert Strip */
    .attention-strip {
        background: #FFFFFF;
        border-radius: 14px;
        border: 1px solid #EEF2F6;
        padding: 0.65rem 1.1rem;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.015);
    }

    .attention-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.3rem 0.7rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        text-decoration: none;
        transition: transform 0.15s ease, opacity 0.15s ease;
        white-space: nowrap;
    }

    .attention-pill:hover {
        transform: translateY(-1px);
        opacity: 0.92;
    }

    /* Calm 3-Tab Navigation */
    .dashboard-tabs {
        border-bottom: 1px solid #E2E8F0;
        gap: 0.5rem;
        scrollbar-width: none;
    }

    .dashboard-tabs::-webkit-scrollbar {
        display: none;
    }

    .dashboard-tabs .nav-link {
        border: 1px solid transparent;
        border-radius: 12px 12px 0 0;
        color: #64748B;
        font-size: 0.86rem;
        font-weight: 600;
        padding: 0.65rem 1.15rem;
        white-space: nowrap;
        background: transparent;
        transition: color 0.15s ease, background-color 0.15s ease;
    }

    .dashboard-tabs .nav-link:hover {
        color: #1D4ED8;
        background-color: rgba(255, 255, 255, 0.6);
        border-color: transparent;
    }

    .dashboard-tabs .nav-link.active {
        color: #1D4ED8;
        background-color: #FFFFFF;
        border-color: #E2E8F0 #E2E8F0 #FFFFFF;
        font-weight: 700;
    }

    /* Soft KPI Cards */
    .soft-kpi-card {
        background: #FFFFFF;
        border: 1px solid #EEF2F6;
        border-radius: 18px;
        padding: 1.35rem 1.4rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.02);
        height: 100%;
    }

    .soft-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: #E0F2FE;
        color: #0284C7;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    /* Modern SaaS Analytics Charts */
    .saas-chart-card {
        background: #FFFFFF;
        border-radius: 18px;
        border: 1px solid #EEF2F6;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.025);
        padding: 1.5rem;
        height: 100%;
        min-width: 0;
        overflow: hidden;
    }

    .chart-pill-badge {
        background-color: #F8FAFC;
        color: #64748B;
        border: 1px solid #E2E8F0;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.25rem 0.7rem;
        white-space: nowrap;
    }

    .series-toggle-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background-color: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 999px;
        padding: 0.24rem 0.65rem;
        font-size: 0.73rem;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .series-toggle-pill:hover {
        background-color: #F1F5F9;
        border-color: #CBD5E1;
    }

    .series-toggle-pill.is-muted {
        opacity: 0.45;
        text-decoration: line-through;
    }

    .series-toggle-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .doughnut-ring-wrap {
        position: relative;
        width: 100%;
        max-width: 190px;
        height: 190px;
        margin: 0 auto 1.15rem;
    }

    .doughnut-center-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        text-align: center;
        padding: 0 1.1rem;
    }

    .cat-progress-track {
        height: 6px;
        width: 100%;
        border-radius: 999px;
        background-color: #F1F5F9;
        overflow: hidden;
    }

    .cat-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.35s ease;
    }

    .compliance-bar-link {
        display: block;
        text-decoration: none;
        padding: 0.42rem 0.6rem;
        border-radius: 10px;
        transition: background-color 0.15s ease;
    }

    .compliance-bar-link:hover {
        background-color: #F8FAFC;
    }

    /* Tab 2: Expenses & Accounting */
    .calm-panel-card {
        background: #FFFFFF;
        border: 1px solid #EEF2F6;
        border-radius: 18px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.02);
        padding: 1.5rem;
    }

    .accounting-summary-strip {
        background: #F8FAFC;
        border: 1px solid #EEF2F6;
        border-radius: 14px;
        padding: 0.9rem 1.1rem;
    }

    .accounting-stat-item {
        min-width: 130px;
    }

    /* Tab 3: ESG Impact */
    .esg-pillar-card {
        background: #F8FAFC;
        border: 1px solid #EEF2F6;
        border-radius: 16px;
        padding: 1.1rem 1.15rem;
        height: 100%;
    }
</style>

@if($errors->any())
    <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-3 py-2 px-3 small fw-semibold">
        <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
    </div>
@endif

<!-- Minimal Single-Row Transparent Header Bar -->
<div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color: #0F172A;">Owner Dashboard</h4>
        <small class="text-muted">
            @if($hasPeriodFilter)
                Period: {{ $startDate ?? 'Beginning' }} to {{ $endDate ?? 'Today' }}
            @else
                Senawang Branch • LHDN-adjusted P&amp;L, expenses &amp; ESG overview
            @endif
        </small>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="GET" action="{{ route('dashboard') }}" class="d-flex flex-wrap align-items-center gap-2">
            @if($activeTab !== 'overview')
                <input type="hidden" name="tab" value="{{ $activeTab }}">
            @endif
            <input type="date" name="start_date" class="form-control form-control-sm dashboard-filter-input" style="width: 145px;" value="{{ $startDate ?? '' }}" aria-label="Start Date" title="Start Date">
            <span class="text-muted small">to</span>
            <input type="date" name="end_date" class="form-control form-control-sm dashboard-filter-input" style="width: 145px;" value="{{ $endDate ?? '' }}" aria-label="End Date" title="End Date">
            <button type="submit" class="btn btn-sm btn-light border fw-semibold px-3 text-nowrap">
                <i class="bi bi-funnel me-1"></i> Apply
            </button>
            @if($hasPeriodFilter)
                <a href="{{ route('dashboard', $activeTab !== 'overview' ? ['tab' => $activeTab] : []) }}" class="btn btn-sm btn-light border text-muted text-nowrap">Reset</a>
            @endif
        </form>

        <a href="{{ route('dashboard.export.csv') }}" class="btn btn-sm btn-primary px-3 text-nowrap">
            <i class="bi bi-download me-1"></i> Export Accounting CSV
        </a>
    </div>
</div>

<!-- Single Slim, Quiet Alert Strip (Needs Attention + Consolidation Deadline) -->
<div class="attention-strip d-flex flex-wrap align-items-center gap-2 mb-4">
    <span class="small fw-bold text-uppercase text-muted me-1" style="letter-spacing: 0.04em; font-size: 0.72rem;">
        <i class="bi bi-bell-fill text-primary me-1"></i> Needs Attention
    </span>

    @if(count($attentionItems ?? []) > 0 || !empty($consolidationBanner))
        @foreach($attentionItems ?? [] as $item)
            @php
                [$pillBg, $pillColor] = match($item['tone']) {
                    'danger' => ['#FEE2E2', '#DC2626'],
                    'warning' => ['#FEF3C7', '#B45309'],
                    default => ['#E0F2FE', '#0284C7'],
                };
            @endphp
            <a href="{{ $item['url'] }}" class="attention-pill" style="background-color: {{ $pillBg }}; color: {{ $pillColor }};">
                <i class="bi {{ $item['icon'] }}"></i>
                <span>{{ $item['label'] }}</span>
                <span class="badge rounded-pill bg-white text-dark">{{ $item['count'] }}</span>
            </a>
        @endforeach

        @if(!empty($consolidationBanner))
            @php
                [$cBg, $cColor, $cBadgeClass] = match($consolidationBanner['tone'] ?? 'info') {
                    'danger' => ['#FEE2E2', '#B91C1C', 'bg-danger text-white'],
                    'warning' => ['#FEF3C7', '#92400E', 'bg-warning text-dark'],
                    default => ['#EFF6FF', '#1D4ED8', 'bg-primary text-white'],
                };
            @endphp
            <a href="{{ route('consolidation.index', ['period' => $consolidationBanner['period']]) }}"
               class="attention-pill"
               style="background-color: {{ $cBg }}; color: {{ $cColor }};">
                <i class="bi bi-calendar-event-fill"></i>
                <span>{{ $consolidationBanner['period_label'] }} Consolidation ({{ $consolidationBanner['eligible_count'] }} due {{ $consolidationBanner['deadline_label'] }})</span>
                <span class="badge rounded-pill {{ $cBadgeClass }}">{{ $consolidationBanner['badge_label'] }}</span>
            </a>
        @endif
    @else
        <span class="attention-pill" style="background-color: #DCFCE7; color: #15803D;">
            <i class="bi bi-check-circle-fill"></i>
            <span>All LHDN &amp; shop checks clear</span>
        </span>
    @endif
</div>

<!-- 3-Tab Navigation -->
<ul class="nav nav-tabs dashboard-tabs flex-nowrap overflow-x-auto mb-4" id="dashboardTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $activeTab === 'overview' ? 'active' : '' }}"
                id="tab-overview-btn"
                data-bs-toggle="tab"
                data-bs-target="#tab-overview"
                type="button"
                role="tab"
                aria-controls="tab-overview"
                aria-selected="{{ $activeTab === 'overview' ? 'true' : 'false' }}">
            <i class="bi bi-grid-1x2 me-1"></i> Overview
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $activeTab === 'expenses' ? 'active' : '' }}"
                id="tab-expenses-btn"
                data-bs-toggle="tab"
                data-bs-target="#tab-expenses"
                type="button"
                role="tab"
                aria-controls="tab-expenses"
                aria-selected="{{ $activeTab === 'expenses' ? 'true' : 'false' }}">
            <i class="bi bi-receipt-cutoff me-1"></i> Expenses &amp; Accounting
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $activeTab === 'esg' ? 'active' : '' }}"
                id="tab-esg-btn"
                data-bs-toggle="tab"
                data-bs-target="#tab-esg"
                type="button"
                role="tab"
                aria-controls="tab-esg"
                aria-selected="{{ $activeTab === 'esg' ? 'true' : 'false' }}">
            <i class="bi bi-leaf me-1"></i> ESG Impact
        </button>
    </li>
</ul>

<div class="tab-content" id="dashboardTabsContent">
    <!-- TAB 1: OVERVIEW (Default Active) -->
    <div class="tab-pane fade {{ $activeTab === 'overview' ? 'show active' : '' }}" id="tab-overview" role="tabpanel" aria-labelledby="tab-overview-btn">
        <!-- Crisp 4-Card KPI Row -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="soft-kpi-card">
                    <div class="soft-kpi-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <small class="text-muted fw-semibold d-block" style="font-size: 0.76rem;">Net Revenue</small>
                        <h4 class="fw-bold mb-1" style="font-size: 1.25rem; color: #0F172A;">RM {{ number_format($totalRevenue, 2) }}</h4>
                        <small class="text-muted d-block" style="font-size: 0.72rem;">
                            ex-SST • {{ $todayOrders }} today • SST: RM {{ number_format($sstCollected, 2) }}
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="soft-kpi-card">
                    <div class="soft-kpi-icon" style="background: #DBEAFE; color: #1D4ED8;">
                        <i class="bi bi-bar-chart-line"></i>
                    </div>
                    <div>
                        <small class="text-muted fw-semibold d-block" style="font-size: 0.76rem;">Gross Profit</small>
                        <h4 class="fw-bold mb-1" style="font-size: 1.25rem; color: #0F172A;">RM {{ number_format($grossProfit, 2) }}</h4>
                        <small class="text-muted d-block" style="font-size: 0.72rem;">
                            COGS: RM {{ number_format($totalCogs, 2) }}
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="soft-kpi-card">
                    <div class="soft-kpi-icon" style="background: {{ $netProfit >= 0 ? '#DCFCE7' : '#FEE2E2' }}; color: {{ $netProfit >= 0 ? '#15803D' : '#DC2626' }};">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <small class="text-muted fw-semibold d-block" style="font-size: 0.76rem;">Net Profit</small>
                        <h4 class="fw-bold mb-1 {{ $netProfit >= 0 ? 'text-dark' : 'text-danger' }}" style="font-size: 1.25rem;">
                            RM {{ number_format($netProfit, 2) }}
                        </h4>
                        <small class="text-muted d-block" style="font-size: 0.72rem;">
                            OpEx: RM {{ number_format($totalExpenses, 2) }}
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="soft-kpi-card">
                    <div class="soft-kpi-icon" style="background: #ECFDF5; color: #059669;">
                        <i class="bi bi-patch-check"></i>
                    </div>
                    <div>
                        <small class="text-muted fw-semibold d-block" style="font-size: 0.76rem;">LHDN Compliance %</small>
                        <h4 class="fw-bold mb-1" style="font-size: 1.25rem; color: #0F172A;">
                            {{ number_format((float) ($lhdnCompliance['compliance_rate_pct'] ?? 0), 1) }}%
                        </h4>
                        <small class="text-muted d-block" style="font-size: 0.72rem;">
                            {{ $lhdnCompliance['compliant_count'] ?? 0 }} / {{ $lhdnCompliance['total_non_cancelled'] ?? 0 }} compliant docs
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two Side-by-Side Chart.js Cards -->
        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <div class="saas-chart-card d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold mb-0" style="color: #0F172A;">6-Month P&amp;L Trend</h6>
                                <small class="text-muted">Monthly revenue (ex-SST) vs. COGS vs. OpEx</small>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <button type="button" class="series-toggle-pill" data-series-index="0">
                                    <span class="series-toggle-dot" style="background-color: #2563EB;"></span>
                                    <span>Net Revenue</span>
                                </button>
                                <button type="button" class="series-toggle-pill" data-series-index="1">
                                    <span class="series-toggle-dot" style="background-color: #F95738;"></span>
                                    <span>COGS</span>
                                </button>
                                <button type="button" class="series-toggle-pill" data-series-index="2">
                                    <span class="series-toggle-dot" style="background-color: #F59E0B;"></span>
                                    <span>OpEx</span>
                                </button>
                                <span class="chart-pill-badge">Last 6 Months</span>
                            </div>
                        </div>
                        <div style="position: relative; height: 270px;">
                            <canvas id="monthlyPnlChart"></canvas>
                        </div>
                    </div>
                    <div class="mt-3 px-3 py-2 rounded-3 small d-flex align-items-center gap-2" style="background-color: #F8FAFC; border: 1px solid #EEF2F6; color: #334155;">
                        <i class="bi bi-lightbulb-fill text-primary flex-shrink-0"></i>
                        <span class="fw-medium">{{ $pnlTakeaway }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="saas-chart-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold mb-0" style="color: #0F172A;">LHDN E-Invoice Compliance Breakdown</h6>
                            <small class="text-muted">Click any row to open filtered invoices or batcher</small>
                        </div>
                        <span class="chart-pill-badge">{{ $periodPillLabel }}</span>
                    </div>

                    <div class="doughnut-ring-wrap">
                        <canvas id="lhdnComplianceChart"></canvas>
                        <div class="doughnut-center-overlay">
                            <span class="text-muted fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.04em; text-transform: uppercase;">Compliant</span>
                            <span class="fw-bold" style="color: #0F172A; font-size: 1.15rem; line-height: 1.25;">
                                {{ number_format((float) ($lhdnCompliance['compliance_rate_pct'] ?? 0), 1) }}%
                            </span>
                            <small class="text-muted" style="font-size: 0.66rem;">
                                {{ $lhdnCompliance['compliant_count'] ?? 0 }} / {{ $lhdnCompliance['total_non_cancelled'] ?? 0 }} docs
                            </small>
                        </div>
                    </div>

                    @if(($lhdnCompliance['total_non_cancelled'] ?? 0) > 0)
                        <div class="d-flex flex-column gap-1">
                            @foreach($complianceRows as $bucket)
                                <a href="{{ $bucket['url'] }}" class="compliance-bar-link">
                                    <div class="d-flex justify-content-between align-items-baseline gap-2 mb-1" style="font-size: 0.8rem;">
                                        <span class="fw-semibold text-truncate" style="color: #0F172A;">
                                            <span class="d-inline-block rounded-circle me-1" style="width: 8px; height: 8px; background-color: {{ $bucket['color'] }};"></span>
                                            {{ $bucket['label'] }}
                                        </span>
                                        <span style="color: #64748B; white-space: nowrap;">
                                            {{ $bucket['count'] }} docs • RM {{ number_format($bucket['amount'], 2) }} ({{ number_format($bucket['pct'], 1) }}%)
                                        </span>
                                    </div>
                                    <div class="cat-progress-track">
                                        <div class="cat-progress-fill" style="width: {{ $bucket['count'] > 0 ? min(100, max(3, $bucket['pct'])) : 0 }}%; background-color: {{ $bucket['color'] }};"></div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="p-4 rounded-4 text-center" style="background-color: #F8FAFC; border: 1px dashed #CBD5E1;">
                            <i class="bi bi-patch-check text-muted fs-4 d-block mb-1"></i>
                            <div class="fw-semibold small" style="color: #334155;">No non-cancelled documents yet</div>
                            <small class="text-muted">POS receipts and LHDN e-invoices in the selected period will appear here.</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: EXPENSES & ACCOUNTING -->
    <div class="tab-pane fade {{ $activeTab === 'expenses' ? 'show active' : '' }}" id="tab-expenses" role="tabpanel" aria-labelledby="tab-expenses-btn">
        <!-- Compact Accounting Summary Strip -->
        <div class="accounting-summary-strip d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div class="d-flex flex-wrap align-items-center gap-4">
                <div class="accounting-stat-item">
                    <small class="text-muted d-block" style="font-size: 0.72rem;">Gross Sales (incl. SST)</small>
                    <span class="fw-bold small text-dark">RM {{ number_format($grossSalesInclTax, 2) }}</span>
                </div>
                <div class="accounting-stat-item">
                    <small class="text-muted d-block" style="font-size: 0.72rem;">SST Collected</small>
                    <span class="fw-bold small text-primary">RM {{ number_format($sstCollected, 2) }}</span>
                </div>
                <div class="accounting-stat-item">
                    <small class="text-muted d-block" style="font-size: 0.72rem;">Credit / Refund Notes</small>
                    <a href="{{ route('orders.index') }}" class="fw-semibold small text-decoration-none">Netted in P&amp;L</a>
                </div>
                <div class="accounting-stat-item">
                    <small class="text-muted d-block" style="font-size: 0.72rem;">COGS</small>
                    <span class="fw-bold small text-dark">RM {{ number_format($totalCogs, 2) }}</span>
                </div>
                <div class="accounting-stat-item">
                    <small class="text-muted d-block" style="font-size: 0.72rem;">Total OpEx</small>
                    <span class="fw-bold small text-danger">RM {{ number_format($totalExpenses, 2) }}</span>
                </div>
            </div>

            <button type="button" class="btn btn-sm btn-primary px-3" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                <i class="bi bi-plus-lg me-1"></i> Add Expense
            </button>
        </div>

        <!-- Shop Operating Expenses Table -->
        <div class="calm-panel-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Shop Operating Expenses</h6>
                    <small class="text-muted">Lorry fuel, staff wages, rent &amp; utilities deducted from Net Profit</small>
                </div>
                <span class="chart-pill-badge">{{ $periodPillLabel }}</span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentExpenses as $exp)
                            @php
                                [$expIcon, $expBg, $expColor] = match(strtoupper($exp->category)) {
                                    'WAGES', 'SALARY', 'STAFF_WAGES'   => ['bi-person-check-fill', '#DBEAFE', '#1D4ED8'],
                                    'UTILITIES', 'ELECTRICITY', 'WATER'=> ['bi-lightning-charge-fill', '#FEF3C7', '#B45309'],
                                    'RENT', 'SHOP_RENT'                => ['bi-shop', '#F3E8FF', '#7E22CE'],
                                    'MAINTENANCE', 'LORRY_MAINTENANCE' => ['bi-wrench-adjustable', '#E0F2FE', '#0284C7'],
                                    'OTHER', 'SUPPLIES', 'MISC'        => ['bi-receipt-cutoff', '#F1F5F9', '#475569'],
                                    default                            => ['bi-fuel-pump-fill', '#FEE2E2', '#DC2626'],
                                };
                            @endphp
                            <tr>
                                <td class="text-muted small text-nowrap">
                                    {{ \Carbon\Carbon::parse($exp->expense_date ?? $exp->created_at)->format('d M Y') }}
                                </td>
                                <td>
                                    <span class="badge rounded-pill fw-semibold px-2 py-1" style="background-color: {{ $expBg }}; color: {{ $expColor }};">
                                        <i class="bi {{ $expIcon }} me-1"></i>{{ $exp->category }}
                                    </span>
                                </td>
                                <td class="fw-semibold text-dark small">{{ $exp->description }}</td>
                                <td class="text-end fw-bold small text-danger text-nowrap">-RM {{ number_format($exp->amount, 2) }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <button type="button"
                                                class="btn btn-sm btn-light border px-2 py-1"
                                                title="Edit Expense"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editExpenseModal"
                                                data-action="{{ route('expenses.update', $exp->id) }}"
                                                data-category="{{ $exp->category }}"
                                                data-amount="{{ number_format((float) $exp->amount, 2, '.', '') }}"
                                                data-date="{{ \Carbon\Carbon::parse($exp->expense_date ?? $exp->created_at)->toDateString() }}"
                                                data-description="{{ $exp->description }}"
                                                onclick="openEditExpenseModal(this)">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('expenses.destroy', $exp->id) }}"
                                              method="POST"
                                              class="d-inline"
                                              data-confirm-title="Delete Operating Expense?"
                                              data-confirm-message="Permanently delete this operating expense ({{ $exp->description }})? This will immediately recalculate your Net Profit."
                                              data-confirm-button="Delete Expense"
                                              data-confirm-variant="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger px-2 py-1" title="Delete Expense">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4 small">
                                    No operating expenses recorded for this period yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: ESG IMPACT -->
    <div class="tab-pane fade {{ $activeTab === 'esg' ? 'show active' : '' }}" id="tab-esg" role="tabpanel" aria-labelledby="tab-esg-btn">
        <!-- Full 3-Column E / S / G Impact Card -->
        <div class="calm-panel-card mb-0" style="border-left: 4px solid #16A34A;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <span class="badge bg-success bg-opacity-10 text-success fw-bold mb-1">TRACK 2 • SME 4.0 &amp; GREEN TRANSITION</span>
                    <h6 class="fw-bold mb-0">Paperless &amp; Green ESG Impact</h6>
                    <small class="text-muted">Live Environmental, Social &amp; Governance telemetry from MyInvois, contractor credit, and delivery fuel logs</small>
                </div>
                <span class="badge bg-light text-success border border-success-subtle">Live DB Telemetry</span>
            </div>

            <div class="row g-3">
                <!-- E: Environmental -->
                <div class="col-12 col-lg-4">
                    <div class="esg-pillar-card">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <span class="fw-bold small text-success"><i class="bi bi-leaf-fill me-1"></i> E · Environmental</span>
                            <span class="badge bg-success-subtle text-success">{{ number_format($esg['digital_adoption_rate'], 1) }}% Digital</span>
                        </div>

                        <div class="mb-2">
                            <small class="text-muted d-block">Paperless Documents</small>
                            <div class="fw-bold text-success fs-5">{{ number_format($esg['paperless_orders_count']) }}</div>
                            <small class="text-muted" style="font-size: 0.73rem;">{{ $esg['sheets_saved'] }} A4/NCR sheets saved • ~{{ number_format($esg['trees_preserved'], 4) }} trees</small>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-12 col-sm-6">
                                <div class="p-2 rounded-3 bg-white border">
                                    <small class="text-muted d-block" style="font-size: 0.68rem;">Printing Saved</small>
                                    <span class="fw-bold small text-primary">RM {{ number_format($esg['rm_printing_saved'], 2) }}</span>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6">
                                <div class="p-2 rounded-3 bg-white border">
                                    <small class="text-muted d-block" style="font-size: 0.68rem;">Paperless CO2e Avoided</small>
                                    <span class="fw-bold small text-dark">{{ number_format($esg['co2_kg_avoided'], 3) }} kg</span>
                                </div>
                            </div>
                        </div>

                        <div class="p-2 rounded-3 bg-white border">
                            <small class="text-muted d-block fw-semibold" style="font-size: 0.7rem;">Delivery Carbon Footprint Tracking</small>
                            <div class="d-flex justify-content-between align-items-baseline mt-1">
                                <span class="fw-bold small text-dark">{{ number_format($esg['delivery_co2_kg'], 2) }} kg CO2e</span>
                                <small class="text-muted" style="font-size: 0.7rem;">{{ number_format($esg['diesel_litres_estimated'], 2) }} L est. diesel</small>
                            </div>
                            <small class="text-muted d-block" style="font-size: 0.7rem;">
                                Lorry Fuel / Delivery: <strong>RM {{ number_format($esg['fuel_rm_per_delivery'], 2) }}</strong> ({{ $esg['site_delivery_orders_count'] }} deliveries)
                            </small>
                        </div>
                    </div>
                </div>

                <!-- S: Social -->
                <div class="col-12 col-lg-4">
                    <div class="esg-pillar-card">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <span class="fw-bold small text-primary"><i class="bi bi-people-fill me-1"></i> S · Social</span>
                            <span class="badge bg-primary-subtle text-primary">{{ $esg['active_credit_contractors_count'] }} Credit SMEs</span>
                        </div>

                        <div class="mb-2">
                            <small class="text-muted d-block">SME Contractor Credit Facility</small>
                            <div class="fw-bold text-primary fs-5">RM {{ number_format($esg['sme_credit_facility_rm'], 2) }}</div>
                            <small class="text-muted" style="font-size: 0.73rem;">Utilized Hutang: RM {{ number_format($esg['sme_credit_utilized_rm'], 2) }}</small>
                        </div>

                        <div class="p-2 rounded-3 bg-white border mb-2">
                            <small class="text-muted d-block" style="font-size: 0.7rem;">Public PII-Masked QR Verifications</small>
                            <div class="fw-bold small text-dark">{{ number_format($esg['public_pii_masked_verified_count']) }} invoices protected</div>
                            <small class="text-muted" style="font-size: 0.68rem;">Buyer name &amp; TIN masked on public /verify/{uuid}</small>
                        </div>

                        <div class="small text-muted pt-1">
                            <div><strong class="text-dark">{{ number_format($esg['self_service_claims_count']) }}</strong> Self-Service E-Invoice Claims</div>
                            <div><strong class="text-dark">{{ number_format($esg['telegram_dispatches_count']) }}</strong> Telegram PDF Dispatches</div>
                        </div>
                    </div>
                </div>

                <!-- G: Governance -->
                <div class="col-12 col-lg-4">
                    <div class="esg-pillar-card">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <span class="fw-bold small text-dark"><i class="bi bi-shield-lock-fill me-1 text-primary"></i> G · Governance</span>
                            <span class="badge bg-success-subtle text-success">{{ number_format($esg['lhdn_compliance_rate'], 1) }}% Compliant</span>
                        </div>

                        <div class="mb-2">
                            <small class="text-muted d-block">LHDN Statutory Compliance Rate</small>
                            <div class="fw-bold text-dark fs-5">{{ number_format($esg['lhdn_compliance_rate'], 1) }}%</div>
                            <small class="text-muted" style="font-size: 0.73rem;">{{ number_format($esg['consolidated_receipts_count']) }} consolidated walk-in receipts</small>
                        </div>

                        <div class="p-2 rounded-3 bg-white border mb-2">
                            <small class="text-muted d-block" style="font-size: 0.7rem;">Staff Security Login Audit</small>
                            <div class="fw-bold small text-dark">{{ number_format($esg['login_audit_events_count']) }} audited sign-in events</div>
                        </div>

                        <div class="p-2 rounded-3 bg-white border">
                            <small class="text-muted d-block" style="font-size: 0.7rem;">Immutable Ledger Controls</small>
                            <span class="badge {{ $esg['immutable_records_enforced'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $esg['immutable_records_enforced'] ? 'Enforced: Soft-Archive + 72h LHDN Lock' : 'Standard' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add Shop Operating Expense -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Log Shop Operating Expense</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('dashboard.expenses.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Expense Category</label>
                        <select name="category" class="form-select" required>
                            <option value="TRANSPORT_FUEL">Lorry Fuel / Diesel</option>
                            <option value="WAGES">Staff Wages</option>
                            <option value="RENT">Shop Rent</option>
                            <option value="UTILITIES">Electricity / Water</option>
                            <option value="MAINTENANCE">Lorry / Forklift Repair</option>
                            <option value="OTHER">Other Expense</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Amount (RM)</label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Date</label>
                            <input type="date" name="expense_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Description / Reference</label>
                        <input type="text" name="description" class="form-control" placeholder="e.g., Petronas Diesel Lorry" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Shop Operating Expense -->
<div class="modal fade" id="editExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Edit Shop Operating Expense</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editExpenseForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Expense Category</label>
                        <select name="category" id="edit_expense_category" class="form-select" required>
                            <option value="TRANSPORT_FUEL">Lorry Fuel / Diesel</option>
                            <option value="WAGES">Staff Wages</option>
                            <option value="RENT">Shop Rent</option>
                            <option value="UTILITIES">Electricity / Water</option>
                            <option value="MAINTENANCE">Lorry / Forklift Repair</option>
                            <option value="OTHER">Other Expense</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Amount (RM)</label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="edit_expense_amount" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Date</label>
                            <input type="date" name="expense_date" id="edit_expense_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Description / Reference</label>
                        <input type="text" name="description" id="edit_expense_description" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const monthlyPnlData = @json($pnl['monthly_series']);
const lhdnComplianceData = @json($complianceChartPayload);

function openEditExpenseModal(btn) {
    document.getElementById('editExpenseForm').action = btn.dataset.action;
    document.getElementById('edit_expense_category').value = btn.dataset.category;
    document.getElementById('edit_expense_amount').value = btn.dataset.amount;
    document.getElementById('edit_expense_date').value = btn.dataset.date;
    document.getElementById('edit_expense_description').value = btn.dataset.description;
}

function formatCompactRm(value) {
    const num = Number(value) || 0;
    const absVal = Math.abs(num);
    const sign = num < 0 ? '-' : '';
    if (absVal >= 1000000) {
        return `${sign}RM ${(absVal / 1000000).toFixed(1).replace(/\.0$/, '')}M`;
    }
    if (absVal >= 1000) {
        return `${sign}RM ${(absVal / 1000).toFixed(1).replace(/\.0$/, '')}k`;
    }
    return `${sign}RM ${Math.round(absVal)}`;
}

function formatFullRm(value) {
    const num = Number(value) || 0;
    return 'RM ' + num.toLocaleString('en-MY', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

(function initDashboardCharts() {
    if (typeof Chart === 'undefined') {
        return;
    }

    Chart.defaults.font.family = "'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif";
    Chart.defaults.color = '#64748B';

    let monthlyChart = null;
    let complianceChart = null;

    const verticalCrosshairPlugin = {
        id: 'verticalCrosshairPlugin',
        afterDatasetsDraw(chart) {
            const tooltip = chart.tooltip;
            const activeElements = tooltip && typeof tooltip.getActiveElements === 'function'
                ? tooltip.getActiveElements()
                : [];
            if (!activeElements || activeElements.length === 0) {
                return;
            }

            const { ctx, chartArea } = chart;
            if (!chartArea) {
                return;
            }

            const x = activeElements[0].element.x;
            const minY = activeElements.reduce((topY, el) => {
                return el.element && typeof el.element.y === 'number'
                    ? Math.min(topY, el.element.y)
                    : topY;
            }, chartArea.bottom);

            ctx.save();
            ctx.beginPath();
            ctx.setLineDash([4, 4]);
            ctx.lineWidth = 1.25;
            ctx.strokeStyle = '#3B82F6';
            ctx.moveTo(x, chartArea.bottom);
            ctx.lineTo(x, Math.max(chartArea.top, minY));
            ctx.stroke();
            ctx.restore();
        }
    };

    const monthlyCanvas = document.getElementById('monthlyPnlChart');
    if (monthlyCanvas && monthlyPnlData && Array.isArray(monthlyPnlData.labels)) {
        monthlyChart = new Chart(monthlyCanvas, {
            type: 'line',
            data: {
                labels: monthlyPnlData.labels,
                datasets: [
                    {
                        label: 'Net Revenue',
                        data: monthlyPnlData.revenue || [],
                        borderColor: '#2563EB',
                        borderWidth: 2.5,
                        tension: 0.42,
                        fill: true,
                        backgroundColor: function (context) {
                            const chart = context.chart;
                            const { ctx, chartArea } = chart;
                            if (!chartArea) {
                                return 'rgba(37, 99, 235, 0.12)';
                            }
                            const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                            gradient.addColorStop(0, 'rgba(37, 99, 235, 0.22)');
                            gradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)');
                            return gradient;
                        },
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBorderWidth: 3,
                        pointHoverBorderColor: '#FFFFFF',
                        pointHoverBackgroundColor: '#2563EB',
                        pointHitRadius: 16
                    },
                    {
                        label: 'COGS',
                        data: monthlyPnlData.cogs || [],
                        borderColor: '#F95738',
                        borderWidth: 2,
                        tension: 0.42,
                        fill: false,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBorderWidth: 3,
                        pointHoverBorderColor: '#FFFFFF',
                        pointHoverBackgroundColor: '#F95738',
                        pointHitRadius: 16
                    },
                    {
                        label: 'OpEx',
                        data: monthlyPnlData.opex || [],
                        borderColor: '#F59E0B',
                        borderWidth: 2,
                        borderDash: [5, 4],
                        tension: 0.42,
                        fill: false,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBorderWidth: 3,
                        pointHoverBorderColor: '#FFFFFF',
                        pointHoverBackgroundColor: '#F59E0B',
                        pointHitRadius: 16
                    }
                ]
            },
            plugins: [verticalCrosshairPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#1E293B',
                        titleColor: '#F8FAFC',
                        bodyColor: '#E2E8F0',
                        cornerRadius: 10,
                        padding: 12,
                        usePointStyle: true,
                        boxWidth: 8,
                        boxHeight: 8,
                        callbacks: {
                            label(context) {
                                return ` ${context.dataset.label}: ${formatFullRm(context.parsed.y)}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#64748B',
                            font: { size: 11, weight: '500' }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: {
                            color: 'rgba(148, 163, 184, 0.14)',
                            drawTicks: false
                        },
                        ticks: {
                            color: '#64748B',
                            padding: 8,
                            font: { size: 11 },
                            callback: (value) => formatCompactRm(value)
                        }
                    }
                }
            }
        });

        document.querySelectorAll('.series-toggle-pill[data-series-index]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const idx = parseInt(btn.dataset.seriesIndex, 10);
                if (Number.isNaN(idx)) {
                    return;
                }
                const currentlyVisible = monthlyChart.isDatasetVisible(idx);
                monthlyChart.setDatasetVisibility(idx, !currentlyVisible);
                btn.classList.toggle('is-muted', currentlyVisible);
                monthlyChart.update();
            });
        });
    }

    const complianceCanvas = document.getElementById('lhdnComplianceChart');
    if (complianceCanvas && lhdnComplianceData) {
        const totalDocs = Number(lhdnComplianceData.total) || 0;
        const hasDocs = totalDocs > 0;

        complianceChart = new Chart(complianceCanvas, {
            type: 'doughnut',
            data: {
                labels: hasDocs ? lhdnComplianceData.labels : ['No Documents Yet'],
                datasets: [{
                    data: hasDocs ? lhdnComplianceData.counts : [1],
                    backgroundColor: hasDocs
                        ? (lhdnComplianceData.colors || ['#10B981', '#2563EB', '#F59E0B', '#EF4444'])
                        : ['#E2E8F0'],
                    borderWidth: 3,
                    borderColor: '#FFFFFF',
                    borderRadius: hasDocs ? 6 : 0,
                    hoverOffset: hasDocs ? 5 : 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '76%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        enabled: hasDocs,
                        backgroundColor: '#1E293B',
                        titleColor: '#F8FAFC',
                        bodyColor: '#E2E8F0',
                        cornerRadius: 10,
                        padding: 12,
                        callbacks: {
                            label(context) {
                                const val = Number(context.parsed) || 0;
                                const pct = totalDocs > 0 ? ((val / totalDocs) * 100).toFixed(1) : '0.0';
                                return ` ${context.label}: ${val} docs (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    document.getElementById('tab-overview-btn')?.addEventListener('shown.bs.tab', () => {
        monthlyChart?.resize();
        complianceChart?.resize();
    });
})();
</script>
@endsection
