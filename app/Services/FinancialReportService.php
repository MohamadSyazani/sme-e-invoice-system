<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ShopExpense;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    /**
     * Order LHDN statuses that are excluded from recognized P&L revenue and COGS.
     *
     * @var array<int, string>
     */
    private const EXCLUDED_LHDN_STATUSES = ['CANCELLED', 'INVALID', 'DRAFT'];

    /**
     * Document type codes that reduce net revenue and SST collected (Credit & Refund Notes).
     *
     * @var array<int, string>
     */
    private const NEGATIVE_DOC_TYPES = ['02', '04'];

    /**
     * Compute period-filtered LHDN-accurate P&L totals and Chart.js datasets.
     *
     * @return array{
     *     start_date: ?string,
     *     end_date: ?string,
     *     today_revenue: float,
     *     today_orders: int,
     *     gross_sales_incl_tax: float,
     *     net_revenue: float,
     *     sst_collected: float,
     *     total_cogs: float,
     *     total_expenses: float,
     *     gross_profit: float,
     *     net_profit: float,
     *     eligible_order_count: int,
     *     monthly_series: array{months: array<int, string>, labels: array<int, string>, revenue: array<int, float>, cogs: array<int, float>, opex: array<int, float>},
     *     category_series: array{labels: array<int, string>, values: array<int, float>},
     *     lhdn_compliance: array{
     *         total_non_cancelled: int,
     *         compliant_count: int,
     *         compliance_rate_pct: float,
     *         cancelled_count: int,
     *         invalid_count: int,
     *         draft_count: int,
     *         buckets: array<int, array{key: string, label: string, count: int, amount: float, pct: float, color: string}>
     *     }
     * }
     */
    public function summarize(?string $startDate = null, ?string $endDate = null): array
    {
        [$start, $end] = $this->parseDateWindow($startDate, $endDate);

        $ordersQuery = Order::query()
            ->where(function ($query): void {
                $query->whereNull('lhdn_status')
                    ->orWhereNotIn('lhdn_status', self::EXCLUDED_LHDN_STATUSES);
            });

        $this->applyDateRange($ordersQuery, 'created_at', $start, $end);

        $eligibleOrders = $ordersQuery->get([
            'id',
            'document_type_code',
            'lhdn_status',
            'subtotal',
            'discount_amount',
            'tax_amount',
            'total_amount',
            'created_at',
        ]);

        $netRevenue = 0.0;
        $sstCollected = 0.0;
        $grossSalesInclTax = 0.0;

        foreach ($eligibleOrders as $order) {
            $sign = $this->resolveSign($order->document_type_code);
            $tax = (float) ($order->tax_amount ?? 0.0);
            $total = (float) $order->total_amount;
            $exTax = $total - $tax;

            $netRevenue += $sign * $exTax;
            $sstCollected += $sign * $tax;
            $grossSalesInclTax += $sign * $total;
        }

        $cogsQuery = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where(function ($query): void {
                $query->whereNull('orders.lhdn_status')
                    ->orWhereNotIn('orders.lhdn_status', self::EXCLUDED_LHDN_STATUSES);
            })
            ->where(function ($query): void {
                $query->whereNull('orders.document_type_code')
                    ->orWhere('orders.document_type_code', '01');
            });

        $this->applyDateRange($cogsQuery, 'orders.created_at', $start, $end);
        $totalCogs = (float) ($cogsQuery->selectRaw('SUM(order_items.quantity * order_items.recorded_cost_price) as total_cogs')->value('total_cogs') ?? 0.0);

        $expenseQuery = ShopExpense::query();
        $this->applyDateRange($expenseQuery, 'expense_date', $start, $end, true);
        $totalExpenses = (float) ($expenseQuery->sum('amount') ?? 0.0);

        $netRevenue = round($netRevenue, 2);
        $sstCollected = round($sstCollected, 2);
        $grossSalesInclTax = round($grossSalesInclTax, 2);
        $totalCogs = round($totalCogs, 2);
        $totalExpenses = round($totalExpenses, 2);
        $grossProfit = round($netRevenue - $totalCogs, 2);
        $netProfit = round($grossProfit - $totalExpenses, 2);

        $todayOrders = Order::query()
            ->whereDate('created_at', Carbon::today())
            ->where(function ($query): void {
                $query->whereNull('lhdn_status')
                    ->orWhereNotIn('lhdn_status', self::EXCLUDED_LHDN_STATUSES);
            })
            ->get(['document_type_code', 'tax_amount', 'total_amount']);

        $todayRevenue = 0.0;
        foreach ($todayOrders as $todayOrder) {
            $sign = $this->resolveSign($todayOrder->document_type_code);
            $todayRevenue += $sign * ((float) $todayOrder->total_amount - (float) ($todayOrder->tax_amount ?? 0.0));
        }

        return [
            'start_date' => $start?->toDateString(),
            'end_date' => $end?->toDateString(),
            'today_revenue' => round($todayRevenue, 2),
            'today_orders' => $todayOrders->count(),
            'gross_sales_incl_tax' => $grossSalesInclTax,
            'net_revenue' => $netRevenue,
            'sst_collected' => $sstCollected,
            'total_cogs' => $totalCogs,
            'total_expenses' => $totalExpenses,
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'eligible_order_count' => $eligibleOrders->count(),
            'monthly_series' => $this->buildMonthlySeries($end),
            'category_series' => $this->buildCategorySeries($start, $end),
            'lhdn_compliance' => $this->buildLhdnComplianceSeries($start, $end),
        ];
    }

    /**
     * Compute category-level Sales, COGS, Gross Profit, and Gross Margin % breakdown.
     *
     * @return array{
     *     rows: array<int, array{category: string, units_sold: int, revenue: float, cogs: float, gross_profit: float, gross_margin_pct: float, revenue_share_pct: float}>,
     *     total_revenue: float,
     *     total_cogs: float,
     *     total_gross_profit: float,
     *     overall_margin_pct: float
     * }
     */
    public function categoryMarginBreakdown(?string $startDate = null, ?string $endDate = null): array
    {
        [$start, $end] = $this->parseDateWindow($startDate, $endDate);

        $query = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->where(function ($q): void {
                $q->whereNull('orders.lhdn_status')
                    ->orWhereNotIn('orders.lhdn_status', self::EXCLUDED_LHDN_STATUSES);
            })
            ->where(function ($q): void {
                $q->whereNull('orders.document_type_code')
                    ->orWhere('orders.document_type_code', '01');
            });

        $this->applyDateRange($query, 'orders.created_at', $start, $end);

        $rows = $query->get([
            'products.category',
            'order_items.subtotal',
            'order_items.quantity',
            'order_items.recorded_cost_price',
        ]);

        $grouped = [];
        foreach ($rows as $row) {
            $category = trim((string) ($row->category ?? ''));
            $category = $category !== '' ? $category : 'Uncategorized';

            if (! array_key_exists($category, $grouped)) {
                $grouped[$category] = [
                    'units_sold' => 0,
                    'revenue' => 0.0,
                    'cogs' => 0.0,
                ];
            }

            $grouped[$category]['units_sold'] += (int) $row->quantity;
            $grouped[$category]['revenue'] += (float) $row->subtotal;
            $grouped[$category]['cogs'] += ((float) $row->quantity) * ((float) $row->recorded_cost_price);
        }

        uasort($grouped, static fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        $totalRevenue = round((float) array_sum(array_column($grouped, 'revenue')), 2);
        $totalCogs = round((float) array_sum(array_column($grouped, 'cogs')), 2);
        $totalGrossProfit = round($totalRevenue - $totalCogs, 2);
        $overallMarginPct = $totalRevenue > 0 ? round(($totalGrossProfit / $totalRevenue) * 100, 1) : 0.0;

        $breakdownRows = [];
        foreach ($grouped as $category => $metrics) {
            $revenue = round($metrics['revenue'], 2);
            $cogs = round($metrics['cogs'], 2);
            $grossProfit = round($revenue - $cogs, 2);
            $grossMarginPct = $revenue > 0 ? round(($grossProfit / $revenue) * 100, 1) : 0.0;
            $revenueSharePct = $totalRevenue > 0 ? round(($revenue / $totalRevenue) * 100, 1) : 0.0;

            $breakdownRows[] = [
                'category' => $category,
                'units_sold' => (int) $metrics['units_sold'],
                'revenue' => $revenue,
                'cogs' => $cogs,
                'gross_profit' => $grossProfit,
                'gross_margin_pct' => $grossMarginPct,
                'revenue_share_pct' => $revenueSharePct,
            ];
        }

        return [
            'rows' => $breakdownRows,
            'total_revenue' => $totalRevenue,
            'total_cogs' => $totalCogs,
            'total_gross_profit' => $totalGrossProfit,
            'overall_margin_pct' => $overallMarginPct,
        ];
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function parseDateWindow(?string $startDate, ?string $endDate): array
    {
        $start = $startDate !== null && $startDate !== ''
            ? Carbon::parse($startDate)->startOfDay()
            : null;
        $end = $endDate !== null && $endDate !== ''
            ? Carbon::parse($endDate)->endOfDay()
            : null;

        if ($start !== null && $end !== null && $start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }

    private function resolveSign(?string $documentTypeCode): int
    {
        return in_array((string) ($documentTypeCode ?: '01'), self::NEGATIVE_DOC_TYPES, true) ? -1 : 1;
    }

    private function applyDateRange(object $query, string $column, ?Carbon $start, ?Carbon $end, bool $dateOnly = false): void
    {
        if ($start !== null) {
            $query->where($column, '>=', $dateOnly ? $start->toDateString() : $start);
        }

        if ($end !== null) {
            $query->where($column, '<=', $dateOnly ? $end->toDateString() : $end);
        }
    }

    /**
     * Build chronological 6-month Revenue vs. COGS vs. OpEx Chart.js series.
     *
     * @return array{months: array<int, string>, labels: array<int, string>, revenue: array<int, float>, cogs: array<int, float>, opex: array<int, float>}
     */
    private function buildMonthlySeries(?Carbon $anchorEnd): array
    {
        $endMonth = ($anchorEnd ? $anchorEnd->copy() : Carbon::now())->startOfMonth();
        $startMonth = $endMonth->copy()->subMonths(5)->startOfMonth();
        $windowEnd = $endMonth->copy()->endOfMonth();

        $months = [];
        $labels = [];
        $revenueMap = [];
        $cogsMap = [];
        $opexMap = [];

        $cursor = $startMonth->copy();
        for ($i = 0; $i < 6; $i++) {
            $key = $cursor->format('Y-m');
            $months[] = $key;
            $labels[] = $cursor->format('M Y');
            $revenueMap[$key] = 0.0;
            $cogsMap[$key] = 0.0;
            $opexMap[$key] = 0.0;
            $cursor->addMonth();
        }

        $windowOrders = Order::query()
            ->where(function ($query): void {
                $query->whereNull('lhdn_status')
                    ->orWhereNotIn('lhdn_status', self::EXCLUDED_LHDN_STATUSES);
            })
            ->where('created_at', '>=', $startMonth)
            ->where('created_at', '<=', $windowEnd)
            ->get(['document_type_code', 'tax_amount', 'total_amount', 'created_at']);

        foreach ($windowOrders as $order) {
            $key = Carbon::parse($order->created_at)->format('Y-m');
            if (! array_key_exists($key, $revenueMap)) {
                continue;
            }
            $sign = $this->resolveSign($order->document_type_code);
            $revenueMap[$key] += $sign * ((float) $order->total_amount - (float) ($order->tax_amount ?? 0.0));
        }

        $windowCogsRows = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where(function ($query): void {
                $query->whereNull('orders.lhdn_status')
                    ->orWhereNotIn('orders.lhdn_status', self::EXCLUDED_LHDN_STATUSES);
            })
            ->where(function ($query): void {
                $query->whereNull('orders.document_type_code')
                    ->orWhere('orders.document_type_code', '01');
            })
            ->where('orders.created_at', '>=', $startMonth)
            ->where('orders.created_at', '<=', $windowEnd)
            ->get(['orders.created_at', 'order_items.quantity', 'order_items.recorded_cost_price']);

        foreach ($windowCogsRows as $row) {
            $key = Carbon::parse($row->created_at)->format('Y-m');
            if (! array_key_exists($key, $cogsMap)) {
                continue;
            }
            $cogsMap[$key] += ((float) $row->quantity) * ((float) $row->recorded_cost_price);
        }

        $windowExpenses = ShopExpense::query()
            ->where('expense_date', '>=', $startMonth->toDateString())
            ->where('expense_date', '<=', $windowEnd->toDateString())
            ->get(['expense_date', 'amount']);

        foreach ($windowExpenses as $expense) {
            $key = Carbon::parse($expense->expense_date)->format('Y-m');
            if (! array_key_exists($key, $opexMap)) {
                continue;
            }
            $opexMap[$key] += (float) $expense->amount;
        }

        return [
            'months' => $months,
            'labels' => $labels,
            'revenue' => array_map(fn (string $m): float => round($revenueMap[$m], 2), $months),
            'cogs' => array_map(fn (string $m): float => round($cogsMap[$m], 2), $months),
            'opex' => array_map(fn (string $m): float => round($opexMap[$m], 2), $months),
        ];
    }

    /**
     * Build Top-Selling Hardware Categories doughnut chart dataset.
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function buildCategorySeries(?Carbon $start, ?Carbon $end): array
    {
        $query = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->where(function ($q): void {
                $q->whereNull('orders.lhdn_status')
                    ->orWhereNotIn('orders.lhdn_status', self::EXCLUDED_LHDN_STATUSES);
            })
            ->where(function ($q): void {
                $q->whereNull('orders.document_type_code')
                    ->orWhere('orders.document_type_code', '01');
            });

        $this->applyDateRange($query, 'orders.created_at', $start, $end);

        $rows = $query->get(['products.category', 'order_items.subtotal']);

        $grouped = [];
        foreach ($rows as $row) {
            $category = trim((string) ($row->category ?? ''));
            $category = $category !== '' ? $category : 'Uncategorized';
            $grouped[$category] = ($grouped[$category] ?? 0.0) + (float) $row->subtotal;
        }

        arsort($grouped);
        $top = array_slice($grouped, 0, 8, true);

        return [
            'labels' => array_keys($top),
            'values' => array_map(fn (float $val): float => round($val, 2), array_values($top)),
        ];
    }

    /**
     * Build LHDN E-Invoice compliance breakdown across non-cancelled documents.
     *
     * @return array{
     *     total_non_cancelled: int,
     *     compliant_count: int,
     *     compliance_rate_pct: float,
     *     cancelled_count: int,
     *     invalid_count: int,
     *     draft_count: int,
     *     buckets: array<int, array{key: string, label: string, count: int, amount: float, pct: float, color: string}>
     * }
     */
    private function buildLhdnComplianceSeries(?Carbon $start, ?Carbon $end): array
    {
        $query = Order::query();
        $this->applyDateRange($query, 'created_at', $start, $end);

        $orders = $query->get(['lhdn_status', 'total_amount']);

        $counts = [
            'validated' => 0,
            'consolidated' => 0,
            'pending_consolidation' => 0,
            'invalid_draft' => 0,
        ];
        $amounts = [
            'validated' => 0.0,
            'consolidated' => 0.0,
            'pending_consolidation' => 0.0,
            'invalid_draft' => 0.0,
        ];

        $cancelledCount = 0;
        $invalidCount = 0;
        $draftCount = 0;

        foreach ($orders as $order) {
            $status = strtoupper((string) ($order->lhdn_status ?? ''));
            $amount = (float) $order->total_amount;

            if ($status === 'CANCELLED') {
                $cancelledCount++;

                continue;
            }

            if (in_array($status, ['VALID', 'VALIDATED'], true)) {
                $counts['validated']++;
                $amounts['validated'] += $amount;
            } elseif ($status === 'CONSOLIDATED') {
                $counts['consolidated']++;
                $amounts['consolidated'] += $amount;
            } elseif ($status === 'PENDING_CONSOLIDATION') {
                $counts['pending_consolidation']++;
                $amounts['pending_consolidation'] += $amount;
            } else {
                $counts['invalid_draft']++;
                $amounts['invalid_draft'] += $amount;
                if ($status === 'INVALID') {
                    $invalidCount++;
                } elseif ($status === 'DRAFT') {
                    $draftCount++;
                }
            }
        }

        $totalNonCancelled = array_sum($counts);
        $compliantCount = $counts['validated'] + $counts['consolidated'];
        $complianceRatePct = $totalNonCancelled > 0
            ? round(($compliantCount / $totalNonCancelled) * 100, 1)
            : 0.0;

        $meta = [
            'validated' => ['label' => 'Validated', 'color' => '#10B981'],
            'consolidated' => ['label' => 'Consolidated', 'color' => '#2563EB'],
            'pending_consolidation' => ['label' => 'Pending Consolidation', 'color' => '#F59E0B'],
            'invalid_draft' => ['label' => 'Invalid / Draft', 'color' => '#EF4444'],
        ];

        $buckets = [];
        foreach ($meta as $key => $info) {
            $count = $counts[$key];
            $buckets[] = [
                'key' => $key,
                'label' => $info['label'],
                'count' => $count,
                'amount' => round($amounts[$key], 2),
                'pct' => $totalNonCancelled > 0 ? round(($count / $totalNonCancelled) * 100, 1) : 0.0,
                'color' => $info['color'],
            ];
        }

        return [
            'total_non_cancelled' => $totalNonCancelled,
            'compliant_count' => $compliantCount,
            'compliance_rate_pct' => $complianceRatePct,
            'cancelled_count' => $cancelledCount,
            'invalid_count' => $invalidCount,
            'draft_count' => $draftCount,
            'buckets' => $buckets,
        ];
    }
}
