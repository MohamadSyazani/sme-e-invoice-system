@extends('layouts.admin')

@section('content')
<style>
    /* Top Header Pill Bar */
    .top-pill-bar {
        background: #FFFFFF;
        border-radius: 20px;
        padding: 0.85rem 1.5rem;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.025);
    }

    .search-clean-input {
        border: none;
        background: transparent;
        outline: none;
        width: 100%;
        font-size: 0.9rem;
        color: #0F172A;
    }

    /* Soft KPI Cards */
    .soft-kpi-card {
        background: #FFFFFF;
        border-radius: 20px;
        padding: 1.35rem 1.4rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.025);
        height: 100%;
    }

    .soft-kpi-icon {
        width: 52px;
        height: 52px;
        border-radius: 16px;
        background: linear-gradient(135deg, #E0F2FE 0%, #BAE6FD 100%);
        color: #0284C7;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }

    /* Royal Blue Feature Card (Used for LHDN & Groq AI) */
    .royal-feature-card {
        background: linear-gradient(135deg, #1E3A8A 0%, #1D4ED8 65%, #2563EB 100%);
        border-radius: 22px;
        padding: 1.6rem;
        color: #FFFFFF;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(29, 78, 216, 0.22);
    }

    .royal-feature-card::after {
        content: '';
        position: absolute;
        width: 160px;
        height: 160px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.07);
        bottom: -50px;
        right: -30px;
        pointer-events: none;
    }

    /* Right-Hand White Summary Panel */
    .right-summary-panel {
        background: #FFFFFF;
        border-radius: 24px;
        padding: 1.75rem 1.5rem;
        box-shadow: 0 4px 24px rgba(15, 23, 42, 0.03);
        height: 100%;
    }

    /* Borderless List Rows (Replaces Cluttered Tables) */
    .clean-list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.9rem 0;
        border-bottom: 1px solid #F1F5F9;
    }

    .clean-list-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .row-icon-soft {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background-color: #E0F2FE;
        color: #0284C7;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .row-icon-alert {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background-color: #FEE2E2;
        color: #DC2626;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    /* Key-Value Summary Rows */
    .kv-summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.6rem 0;
        font-size: 0.85rem;
    }

    /* Mini Sub-Cards for Audit Log */
    .audit-mini-card {
        border: 1px solid #F1F5F9;
        border-radius: 16px;
        padding: 0.8rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.6rem;
    }

    /* AI Output FinTech Card Formatting */
    .ai-insight-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 1rem;
    }

    .ai-mini-card {
        background-color: #F8FAFC;
        border: 1px solid #EEF2F6;
        border-radius: 16px;
        padding: 1.15rem;
        height: 100%;
    }

    .ai-mini-header {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        margin-bottom: 0.85rem;
        padding-bottom: 0.65rem;
        border-bottom: 1px solid #E2E8F0;
    }

    .ai-mini-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .ai-mini-card ul {
        list-style: none;
        padding-left: 0;
        margin-bottom: 0;
    }

    .ai-mini-card ul li {
        position: relative;
        padding-left: 1.1rem;
        margin-bottom: 0.55rem;
        font-size: 0.82rem;
        color: #334155;
        line-height: 1.5;
    }

    .ai-mini-card ul li:last-child {
        margin-bottom: 0;
    }

    .ai-mini-card ul li::before {
        content: '•';
        position: absolute;
        left: 0;
        top: 0;
        color: #2563EB;
        font-weight: 800;
    }

    /* Modern SaaS Analytics Charts */
    .saas-chart-card {
        background: #FFFFFF;
        border-radius: 16px;
        border: 1px solid #EEF2F6;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        padding: 1.4rem 1.5rem;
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
        padding: 0.25rem 0.65rem;
        font-size: 0.74rem;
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

    .category-analytics-grid {
        display: grid;
        grid-template-columns: minmax(180px, 44%) minmax(0, 56%);
        gap: 1.5rem;
        align-items: center;
    }

    .doughnut-ring-wrap {
        position: relative;
        width: 100%;
        max-width: 210px;
        height: 210px;
        margin: 0 auto;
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
        padding: 0 1.25rem;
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

    @media (max-width: 575.98px) {
        .category-analytics-grid {
            grid-template-columns: 1fr;
        }
    }

    .attention-strip {
        background: #FFFFFF;
        border-radius: 16px;
        border: 1px solid #EEF2F6;
        padding: 0.75rem 1.15rem;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.02);
    }

    .attention-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        transition: transform 0.15s ease;
    }

    .attention-pill:hover {
        transform: translateY(-1px);
    }

    .compliance-bar-link {
        display: block;
        text-decoration: none;
        padding: 0.45rem 0.65rem;
        border-radius: 12px;
        transition: background-color 0.15s ease;
    }

    .compliance-bar-link:hover {
        background-color: #F8FAFC;
    }

    .esg-pillar-card {
        background: #F8FAFC;
        border: 1px solid #EEF2F6;
        border-radius: 16px;
        padding: 1rem 1.1rem;
        height: 100%;
    }
</style>

@if(session('success'))
    <div class="alert alert-success border-0 rounded-4 shadow-sm mb-3 py-2 px-3 small fw-semibold">
        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-3 py-2 px-3 small fw-semibold">
        <i class="bi bi-exclamation-circle-fill me-1"></i> {{ session('error') }}
    </div>
@endif

<!-- Top Search & Quick Action Pill Bar -->
<div class="top-pill-bar d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <div class="d-flex align-items-center gap-2 flex-grow-1">
        <i class="bi bi-search text-muted"></i>
        <input type="text" class="search-clean-input" placeholder="Search invoices, SKU, or contractor accounts..." onkeypress="if(event.key === 'Enter') window.location.href='{{ route('orders.index') }}?search=' + this.value">
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('pos') }}" class="btn btn-sm btn-light border fw-semibold text-dark">
            <i class="bi bi-bag-check text-primary me-1"></i> Open POS
        </a>
        <a href="{{ route('dashboard.export.csv') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-download me-1"></i> Export CSV Ledger
        </a>
    </div>
</div>

<!-- Needs Attention LHDN & Operations Strip -->
<div class="attention-strip d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="small fw-bold text-uppercase text-muted me-1" style="letter-spacing: 0.04em;">
            <i class="bi bi-bell-fill text-primary me-1"></i> Needs Attention
        </span>
        @if(count($attentionItems ?? []) > 0)
            @foreach($attentionItems as $item)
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
        @else
            <span class="attention-pill" style="background-color: #DCFCE7; color: #15803D;">
                <i class="bi bi-check-circle-fill"></i>
                <span>All Clear — No pending LHDN claims, invalid invoices, low-stock alerts, or high-risk Hutang</span>
            </span>
        @endif
    </div>
</div>

@if(!empty($consolidationBanner))
    @php
        $bannerAlertClass = match($consolidationBanner['tone'] ?? 'info') {
            'danger' => 'alert-danger',
            'warning' => 'alert-warning',
            default => 'alert-info',
        };
        $bannerBadgeClass = match($consolidationBanner['tone'] ?? 'info') {
            'danger' => 'bg-danger text-white',
            'warning' => 'bg-warning text-dark',
            default => 'bg-primary text-white',
        };
    @endphp
    <div class="alert {{ $bannerAlertClass }} border-0 rounded-4 shadow-sm py-2 px-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small">
                <span class="fw-bold"><i class="bi bi-calendar-event-fill me-1"></i> LHDN 7-Day Monthly Consolidation ({{ $consolidationBanner['period_label'] }}):</span>
                {{ $consolidationBanner['eligible_count'] }} unbatched walk-in receipt(s) due by <strong>{{ $consolidationBanner['deadline_label'] }}</strong> (MYT).
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge {{ $bannerBadgeClass }} rounded-pill px-3 py-1 fw-bold">
                    {{ $consolidationBanner['badge_label'] }}
                </span>
                <a href="{{ route('consolidation.index', ['period' => $consolidationBanner['period']]) }}" class="btn btn-sm btn-light border fw-semibold">
                    Open Batcher
                </a>
            </div>
        </div>
    </div>
@endif

<!-- Financial P&L Period Filter -->
<form method="GET" action="{{ route('dashboard') }}" class="card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted mb-1">P&amp;L Start Date</label>
            <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate ?? '' }}">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted mb-1">P&amp;L End Date</label>
            <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate ?? '' }}">
        </div>
        <div class="col-md-4 d-flex gap-2 align-items-center">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Apply P&amp;L Filter
            </button>
            <a href="{{ route('dashboard') }}" class="btn btn-sm btn-light border">Reset</a>
        </div>
    </div>
    @if(!empty($startDate) || !empty($endDate))
        <div class="mt-2 small text-primary fw-semibold">
            Showing LHDN-adjusted P&amp;L &amp; ESG metrics for period: {{ $startDate ?? 'Beginning' }} to {{ $endDate ?? 'Today' }}
        </div>
    @endif
</form>

<!-- 4 Clean KPI Cards (LHDN-Accurate Hardware Store Metrics) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="soft-kpi-card">
            <div class="soft-kpi-icon">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0" style="font-size: 1.2rem;">RM {{ number_format($totalRevenue, 2) }}</h4>
                <small class="text-muted d-block" style="font-size: 0.76rem;">Net Revenue (ex-SST) • {{ $todayOrders }} today</small>
                <small class="text-primary fw-semibold" style="font-size: 0.7rem;">SST Payable: RM {{ number_format($sstCollected, 2) }}</small>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="soft-kpi-card">
            <div class="soft-kpi-icon">
                <i class="bi bi-calculator"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0" style="font-size: 1.2rem;">RM {{ number_format($totalCogs + $totalExpenses, 2) }}</h4>
                <small class="text-muted d-block" style="font-size: 0.76rem;">COGS + OpEx</small>
                <small class="text-muted" style="font-size: 0.7rem;">COGS: RM {{ number_format($totalCogs, 2) }}</small>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="soft-kpi-card">
            <div class="soft-kpi-icon">
                <i class="bi bi-graph-up-arrow"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 {{ $netProfit >= 0 ? 'text-dark' : 'text-danger' }}" style="font-size: 1.2rem;">
                    RM {{ number_format($netProfit, 2) }}
                </h4>
                <small class="text-muted d-block" style="font-size: 0.76rem;">True Net Profit</small>
                <small class="text-muted" style="font-size: 0.7rem;">Gross: RM {{ number_format($grossProfit, 2) }}</small>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="soft-kpi-card">
            <div class="soft-kpi-icon">
                <i class="bi bi-people"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-danger" style="font-size: 1.2rem;">RM {{ number_format($totalHutang, 2) }}</h4>
                <small class="text-muted" style="font-size: 0.76rem;">Uncollected Hutang ({{ $debtorsCount }})</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- LEFT WORKSPACE COLUMN (8 COLS) -->
    <div class="col-xl-8 d-flex flex-column gap-4">

        <!-- 1. Shop Operating Expenses (Clean List + Modal Trigger) -->
        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h6 class="fw-bold mb-0">Shop Operating Expenses</h6>
                    <small class="text-muted">Lorry fuel, staff wages, rent & utilities deducted from profit</small>
                </div>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                    <i class="bi bi-plus-lg me-1"></i> Log Expense
                </button>
            </div>

            <div class="d-flex align-items-baseline gap-2 my-2 pb-2 border-bottom">
                <h4 class="fw-bold mb-0">RM {{ number_format($totalExpenses, 2) }}</h4>
                <small class="text-muted">Cumulative OpEx</small>
            </div>

            <div>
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
                <div class="clean-list-row">
                    <div class="d-flex align-items-center gap-3">
                        <div class="row-icon-soft" style="background-color: {{ $expBg }}; color: {{ $expColor }};">
                            <i class="bi {{ $expIcon }}"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">{{ $exp->description }}</div>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                {{ $exp->category }} • {{ \Carbon\Carbon::parse($exp->expense_date ?? $exp->created_at)->format('d M Y') }}
                            </small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="fw-bold small text-danger me-1">
                            -RM {{ number_format($exp->amount, 2) }}
                        </div>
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
                        <form action="{{ route('expenses.destroy', $exp->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this operating expense?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-light border text-danger px-2 py-1" title="Delete Expense">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="text-center text-muted py-4 small">
                    No operating expenses recorded yet.
                </div>
                @endforelse
            </div>
        </div>

        <!-- 2. Bottom Split: Low Stock Replenishment Alerts + Groq AI Intelligence -->
        <div class="row g-4">
            <!-- Low Stock Alerts List -->
            <div class="col-lg-7">
                <div class="card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold mb-0">Low Stock Replenishment</h6>
                            <small class="text-muted">Items below safety threshold</small>
                        </div>
                        <a href="{{ route('products.index') }}" class="btn btn-sm btn-light border text-secondary">
                            GRN Stock-In
                        </a>
                    </div>

                    <div>
                        @forelse($lowStockProducts as $prod)
                        <div class="clean-list-row">
                            <div class="d-flex align-items-center gap-3">
                                <div class="row-icon-alert">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                                <div>
                                    <div class="fw-bold small">{{ $prod->name }}</div>
                                    <small class="text-muted" style="font-size: 0.74rem;">
                                        SKU: {{ $prod->sku }} • Min: {{ $prod->low_stock_threshold }} {{ $prod->unit_type }}
                                    </small>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="fw-bold small text-danger d-block">{{ $prod->stock_quantity }} {{ $prod->unit_type }}</span>
                                <small class="text-muted" style="font-size: 0.7rem;">Remaining</small>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-4 text-success small fw-semibold">
                            <i class="bi bi-check-circle-fill me-1"></i> All hardware stock levels are healthy.
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Royal Blue Groq AI Feature Card -->
            <div class="col-lg-5">
                <div class="royal-feature-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge bg-white bg-opacity-25 text-white mb-2">GROQ AI ENGINE</span>
                        <h5 class="fw-bold mb-2" style="line-height: 1.35;">
                            Predictive Stock & Contractor Intelligence
                        </h5>
                        <p class="small text-white text-opacity-75 mb-3">
                            Generate live restocking recommendations, contractor lifecycle predictions, and dead-stock bundles.
                        </p>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mt-2">
                        <button type="button" id="btn-generate-ai" class="btn btn-sky px-3 py-2 shadow-sm">
                            Generate Analysis
                        </button>
                        <i class="bi bi-stars text-white text-opacity-25" style="font-size: 3rem;"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Groq AI Output Card (Appears cleanly below when triggered) -->
        <div id="ai-loading" class="card p-4 text-center d-none">
            <div class="spinner-border text-primary mx-auto" role="status"></div>
            <p class="mt-2 mb-0 text-muted small">Analyzing Senawang inventory & contractor order history...</p>
        </div>

        <div id="ai-insights-container" class="card p-4 d-none"></div>

        <!-- 3. Chart.js Financial Analytics (Monthly P&L + LHDN E-Invoice Compliance Ring) -->
        @php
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
        @endphp

        <div class="row g-4">
            <div class="col-12">
                <div class="saas-chart-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold mb-0" style="color: #0F172A;">Monthly Revenue vs. COGS vs. OpEx</h6>
                            <small class="text-muted">6-month LHDN-valid revenue (ex-SST) and cost trend</small>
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
                    <div class="mt-3 px-3 py-2 rounded-3 small d-flex align-items-center gap-2" style="background-color: #F8FAFC; border: 1px solid #EEF2F6; color: #334155;">
                        <i class="bi bi-lightbulb-fill text-primary flex-shrink-0"></i>
                        <span class="fw-medium">{{ $pnlTakeaway }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="saas-chart-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold mb-0" style="color: #0F172A;">LHDN E-Invoice Compliance Breakdown</h6>
                            <small class="text-muted">Click any status bar to open the filtered MyInvois ledger or monthly batcher</small>
                        </div>
                        <span class="chart-pill-badge">{{ $periodPillLabel }}</span>
                    </div>

                    <div class="category-analytics-grid">
                        <div class="doughnut-ring-wrap">
                            <canvas id="lhdnComplianceChart"></canvas>
                            <div class="doughnut-center-overlay">
                                <span class="text-muted fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.04em; text-transform: uppercase;">Compliant</span>
                                <span class="fw-bold" style="color: #0F172A; font-size: 1.18rem; line-height: 1.25;">
                                    {{ number_format((float) ($lhdnCompliance['compliance_rate_pct'] ?? 0), 1) }}%
                                </span>
                                <small class="text-muted" style="font-size: 0.68rem;">
                                    {{ $lhdnCompliance['compliant_count'] ?? 0 }} / {{ $lhdnCompliance['total_non_cancelled'] ?? 0 }} docs
                                </small>
                            </div>
                        </div>

                        <div>
                            @if(($lhdnCompliance['total_non_cancelled'] ?? 0) > 0)
                                <div class="d-flex flex-column gap-2">
                                    @foreach($complianceRows as $bucket)
                                        <a href="{{ $bucket['url'] }}" class="compliance-bar-link">
                                            <div class="d-flex justify-content-between align-items-baseline gap-2 mb-1" style="font-size: 0.82rem;">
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
        </div>

        <!-- 4. Track 2 (SME 4.0 & Green Transition): Full E-S-G Impact Card -->
        <div class="card p-4" style="border-left: 4px solid #16A34A;">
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
                <div class="col-lg-4">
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
                            <div class="col-6">
                                <div class="p-2 rounded-3 bg-white border">
                                    <small class="text-muted d-block" style="font-size: 0.68rem;">Printing Saved</small>
                                    <span class="fw-bold small text-primary">RM {{ number_format($esg['rm_printing_saved'], 2) }}</span>
                                </div>
                            </div>
                            <div class="col-6">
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
                <div class="col-lg-4">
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
                <div class="col-lg-4">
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

    <!-- RIGHT SUMMARY PANEL (4 COLS) -->
    <div class="col-xl-4">
        <div class="right-summary-panel d-flex flex-column justify-content-between">
            <div>
                <!-- Owner Profile Header -->
                <div class="d-flex align-items-center gap-3 mb-4 pb-2 border-bottom">
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-primary"
                         style="width: 48px; height: 48px; background-color: #E0F2FE; font-size: 1.1rem;">
                        {{ substr(Auth::user()->name ?? 'A', 0, 1) }}
                    </div>
                    <div>
                        <div class="fw-bold" style="font-size: 0.98rem;">Hello, {{ Auth::user()->name ?? 'Owner' }}</div>
                        <small class="text-muted" style="font-size: 0.78rem;">Senawang Branch • {{ Auth::user()->role ?? 'OWNER' }}</small>
                    </div>
                </div>

                <!-- LHDN MyInvois Consolidation Hub -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small">LHDN MyInvois Consolidation</span>
                    <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">Class Code 022</span>
                </div>

                <div class="royal-feature-card mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-white text-opacity-75 fw-medium">Pending Walk-In Value</span>
                        <i class="bi bi-patch-check-fill text-info fs-5"></i>
                    </div>
                    <h3 class="fw-bold mb-3">RM {{ number_format($pendingLhdnAmount, 2) }}</h3>

                    <div class="d-flex justify-content-between pt-2 border-top border-white border-opacity-25 small">
                        <div>
                            <small class="text-white text-opacity-50 d-block" style="font-size: 0.68rem;">QUEUED RECEIPTS</small>
                            <span class="fw-bold">{{ $pendingLhdnCount }} Walk-ins</span>
                        </div>
                        <div class="text-end">
                            <small class="text-white text-opacity-50 d-block" style="font-size: 0.68rem;">LHDN VALIDATED</small>
                            <span class="fw-bold">{{ $validatedLhdnCount }} Invoices</span>
                        </div>
                    </div>
                </div>

                <form action="{{ route('dashboard.lhdn.consolidate') }}" method="POST" class="mb-4">
                    @csrf
                    <button type="submit" class="btn btn-primary w-100 py-2" {{ $pendingLhdnCount === 0 ? 'disabled' : '' }}>
                        <i class="bi bi-cloud-check me-1"></i> Consolidate & Submit {{ $pendingLhdnCount }} Receipts
                    </button>
                </form>

                <!-- Financial Breakdown (Clean Key-Value Rows) -->
                <div class="fw-bold small mb-2">Profit &amp; Margin Breakdown</div>
                <div class="mb-4 pb-2 border-bottom">
                    <div class="kv-summary-row">
                        <span class="text-muted">Today's Net Revenue ({{ $todayOrders }} orders)</span>
                        <span class="fw-bold text-primary">+RM {{ number_format($todayRevenue, 2) }}</span>
                    </div>
                    <div class="kv-summary-row">
                        <span class="text-muted">Net Revenue (ex-SST)</span>
                        <span class="fw-bold">RM {{ number_format($totalRevenue, 2) }}</span>
                    </div>
                    <div class="kv-summary-row">
                        <span class="text-muted">SST Collected (Payable)</span>
                        <span class="fw-bold text-secondary">RM {{ number_format($sstCollected, 2) }}</span>
                    </div>
                    <div class="kv-summary-row">
                        <span class="text-muted">Cost of Goods Sold (COGS)</span>
                        <span class="fw-bold">RM {{ number_format($totalCogs, 2) }}</span>
                    </div>
                    <div class="kv-summary-row">
                        <span class="text-muted">Gross Profit Margin</span>
                        <span class="fw-bold">RM {{ number_format($grossProfit, 2) }}</span>
                    </div>
                    <div class="kv-summary-row">
                        <span class="text-muted">Operating Expenses</span>
                        <span class="fw-bold text-danger">-RM {{ number_format($totalExpenses, 2) }}</span>
                    </div>
                    <div class="kv-summary-row border-top pt-2 mt-1">
                        <span class="fw-bold text-dark">True Net Profit</span>
                        <span class="fw-bold {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">RM {{ number_format($netProfit, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Staff Shift & Security Audit Log -->
            <div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold small">Recent Staff Shift Logins</span>
                    <small class="text-muted" style="font-size: 0.72rem;">Audit Trail</small>
                </div>

                @forelse($recentLogins->take(4) as $log)
                <div class="audit-mini-card">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                             style="width: 32px; height: 32px; background: #F1F5F9; color: #0F172A; font-size: 0.78rem;">
                            {{ substr($log->name, 0, 1) }}
                        </div>
                        <div>
                            <div class="fw-bold" style="font-size: 0.82rem;">{{ $log->name }}</div>
                            <small class="text-muted" style="font-size: 0.7rem;">
                                {{ $log->role }} • {{ \Carbon\Carbon::parse($log->login_at)->format('d M, h:i A') }}
                            </small>
                        </div>
                    </div>
                    <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">{{ $log->ip_address }}</span>
                </div>
                @empty
                <div class="text-muted small text-center py-2">No shift logins recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Modal: Log Shop Operating Expense -->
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
                            <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>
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
        const monthlyChart = new Chart(monthlyCanvas, {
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

        new Chart(complianceCanvas, {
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
})();
</script>

<script>
function renderAiError(container, message) {
    container.replaceChildren();
    const errDiv = document.createElement('div');
    errDiv.className = 'text-danger fw-bold';
    errDiv.textContent = message;
    container.appendChild(errDiv);
}

function renderAiInsights(container, data) {
    container.replaceChildren();

    const headerRow = document.createElement('div');
    headerRow.className = 'd-flex justify-content-between align-items-center mb-3';

    const headerLeft = document.createElement('div');
    headerLeft.className = 'd-flex align-items-center gap-2 flex-wrap';

    const liveBadge = document.createElement('span');
    liveBadge.className = 'badge rounded-pill px-3 py-1 fw-bold';
    liveBadge.style.background = '#E0F2FE';
    liveBadge.style.color = '#0284C7';
    liveBadge.textContent = 'LIVE GROQ INTELLIGENCE';

    const subNote = document.createElement('small');
    subNote.className = 'text-muted';
    subNote.textContent = 'Generated from active Senawang inventory & contractor order ledger';

    headerLeft.appendChild(liveBadge);
    headerLeft.appendChild(subNote);
    headerRow.appendChild(headerLeft);
    container.appendChild(headerRow);

    const grid = document.createElement('div');
    grid.className = 'ai-insight-grid';

    const palette = [
        { bg: '#E0F2FE', color: '#0284C7', icon: 'bi-cloud-rain-heavy-fill' },
        { bg: '#DBEAFE', color: '#1D4ED8', icon: 'bi-diagram-3-fill' },
        { bg: '#DCFCE7', color: '#15803D', icon: 'bi-box2-heart-fill' }
    ];

    const cards = Array.isArray(data.cards) ? data.cards : [];
    if (cards.length === 0) {
        renderAiError(container, 'No AI insights available yet.');
        return;
    }

    cards.forEach((card, idx) => {
        const theme = palette[idx % palette.length];
        const cardEl = document.createElement('div');
        cardEl.className = 'ai-mini-card';

        const cardHeader = document.createElement('div');
        cardHeader.className = 'ai-mini-header';

        const iconBox = document.createElement('div');
        iconBox.className = 'ai-mini-icon';
        iconBox.style.background = theme.bg;
        iconBox.style.color = theme.color;

        const iconEl = document.createElement('i');
        iconEl.className = `bi ${theme.icon}`;
        iconBox.appendChild(iconEl);

        const titleWrap = document.createElement('div');
        const titleEl = document.createElement('div');
        titleEl.className = 'fw-bold small text-dark';
        titleEl.textContent = card.title || 'AI Insight';

        const badgeEl = document.createElement('small');
        badgeEl.className = 'text-muted';
        badgeEl.style.fontSize = '0.7rem';
        badgeEl.textContent = card.badge || 'Operations';

        titleWrap.appendChild(titleEl);
        titleWrap.appendChild(badgeEl);
        cardHeader.appendChild(iconBox);
        cardHeader.appendChild(titleWrap);
        cardEl.appendChild(cardHeader);

        const list = document.createElement('ul');
        if (card.summary) {
            const summaryItem = document.createElement('li');
            summaryItem.textContent = card.summary;
            list.appendChild(summaryItem);
        }
        if (card.action) {
            const actionItem = document.createElement('li');
            const actionLabel = document.createElement('strong');
            actionLabel.textContent = 'Recommended Action: ';
            actionItem.appendChild(actionLabel);
            actionItem.appendChild(document.createTextNode(card.action));
            list.appendChild(actionItem);
        }

        cardEl.appendChild(list);
        grid.appendChild(cardEl);
    });

    container.appendChild(grid);
}

document.getElementById('btn-generate-ai')?.addEventListener('click', function () {
    const btn = this;
    const loading = document.getElementById('ai-loading');
    const container = document.getElementById('ai-insights-container');

    btn.disabled = true;
    loading.classList.remove('d-none');
    container.classList.add('d-none');

    fetch("{{ route('api.ai.insights') }}", {
        headers: { 'Accept': 'application/json' }
    })
        .then(res => res.json())
        .then(data => {
            loading.classList.add('d-none');
            btn.disabled = false;
            container.classList.remove('d-none');
            if (data.status === 'success') {
                renderAiInsights(container, data);
            } else {
                renderAiError(container, `Error: ${data.message || 'Unable to generate insights.'}`);
            }
        })
        .catch(err => {
            loading.classList.add('d-none');
            btn.disabled = false;
            container.classList.remove('d-none');
            renderAiError(container, `Request failed: ${err.message}`);
        });
});
</script>
@endsection