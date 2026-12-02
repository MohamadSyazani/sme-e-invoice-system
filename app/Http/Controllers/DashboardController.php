<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShopExpense;
use App\Services\AiInsightsService;
use App\Services\ConsolidatedEinvoiceService;
use App\Services\EsgMetricsService;
use App\Services\FinancialReportService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AiInsightsService $aiInsights,
        private readonly ConsolidatedEinvoiceService $consolidationService,
        private readonly FinancialReportService $financialReport,
        private readonly EsgMetricsService $esgMetrics,
    ) {}

    public function index(Request $request)
    {
        $startDate = $this->normalizeDate($request->query('start_date'));
        $endDate = $this->normalizeDate($request->query('end_date'));

        if ($startDate !== null && $endDate !== null && $startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $pnl = $this->financialReport->summarize($startDate, $endDate);
        $esg = $this->esgMetrics->compute($startDate, $endDate);

        $todayRevenue = $pnl['today_revenue'];
        $totalRevenue = $pnl['net_revenue'];
        $todayOrders = $pnl['today_orders'];
        $totalCogs = $pnl['total_cogs'];
        $totalExpenses = $pnl['total_expenses'];
        $grossProfit = $pnl['gross_profit'];
        $netProfit = $pnl['net_profit'];
        $sstCollected = $pnl['sst_collected'];
        $grossSalesInclTax = $pnl['gross_sales_incl_tax'];

        $totalHutang = Customer::sum('current_debt');
        $debtorsCount = Customer::where('current_debt', '>', 0)->count();

        $pendingLhdnCount = Order::where('lhdn_status', 'PENDING_CONSOLIDATION')->count();
        $pendingLhdnAmount = Order::where('lhdn_status', 'PENDING_CONSOLIDATION')->sum('total_amount');
        $validatedLhdnCount = Order::whereIn('lhdn_status', ['VALID', 'VALIDATED', 'CONSOLIDATED'])->count();

        $lowStockProducts = Product::whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->where('status', 'ACTIVE')
            ->get();

        $expenseQuery = ShopExpense::with('user')
            ->orderBy('expense_date', 'desc')
            ->latest();

        if ($startDate !== null) {
            $expenseQuery->where('expense_date', '>=', $startDate);
        }
        if ($endDate !== null) {
            $expenseQuery->where('expense_date', '<=', $endDate);
        }

        $recentExpenses = $expenseQuery->take(10)->get();

        $recentLogins = DB::table('user_login_logs')
            ->join('users', 'user_login_logs.user_id', '=', 'users.id')
            ->select('user_login_logs.*', 'users.name', 'users.role')
            ->orderBy('user_login_logs.login_at', 'desc')
            ->take(5)
            ->get();

        $pendingClaimsCount = EinvoiceRequest::where('status', 'PENDING')->count();
        $invalidOrdersCount = Order::where('lhdn_status', 'INVALID')->count();
        $draftOrdersCount = Order::where('lhdn_status', 'DRAFT')->count();
        $invalidOrDraftCount = $invalidOrdersCount + $draftOrdersCount;
        $invalidOrDraftStatus = ($invalidOrdersCount > 0 && $draftOrdersCount > 0)
            ? 'NEEDS_ACTION'
            : ($invalidOrdersCount > 0 ? 'INVALID' : 'DRAFT');

        $highRiskHutangCount = Customer::query()
            ->where('customer_type', 'CONTRACTOR')
            ->where(function ($query): void {
                $query->whereNull('status')->orWhere('status', 'ACTIVE');
            })
            ->where('credit_limit', '>', 0)
            ->get(['credit_limit', 'current_debt'])
            ->filter(fn (Customer $c): bool => ((float) $c->current_debt / (float) $c->credit_limit) >= 0.80)
            ->count();

        $attentionItems = array_values(array_filter([
            [
                'key' => 'claims',
                'label' => 'Pending Buyer Claims',
                'count' => $pendingClaimsCount,
                'url' => route('customers.einvoice-requests.index', ['status' => 'PENDING']),
                'icon' => 'bi-inbox-fill',
                'tone' => 'warning',
            ],
            [
                'key' => 'consolidation',
                'label' => 'Unbatched Walk-In Receipts',
                'count' => $pendingLhdnCount,
                'url' => route('consolidation.index'),
                'icon' => 'bi-layers-fill',
                'tone' => 'primary',
            ],
            [
                'key' => 'invalid_draft',
                'label' => 'Invalid / Draft Invoices',
                'count' => $invalidOrDraftCount,
                'url' => route('orders.index', ['status' => $invalidOrDraftStatus]),
                'icon' => 'bi-exclamation-triangle-fill',
                'tone' => 'danger',
            ],
            [
                'key' => 'low_stock',
                'label' => 'Low-Stock SKUs',
                'count' => $lowStockProducts->count(),
                'url' => route('products.report'),
                'icon' => 'bi-box-seam-fill',
                'tone' => 'warning',
            ],
            [
                'key' => 'high_risk_hutang',
                'label' => 'High-Risk Hutang (>=80%)',
                'count' => $highRiskHutangCount,
                'url' => route('customers.report'),
                'icon' => 'bi-shield-exclamation',
                'tone' => 'danger',
            ],
        ], static fn (array $item): bool => $item['count'] > 0));

        $pnlTakeaway = $this->buildMonthlyPnlTakeaway($pnl['monthly_series']);
        $consolidationBanner = $this->resolveConsolidationBanner();

        return view('dashboard', compact(
            'startDate',
            'endDate',
            'pnl',
            'esg',
            'todayRevenue',
            'totalRevenue',
            'todayOrders',
            'totalCogs',
            'totalExpenses',
            'grossProfit',
            'netProfit',
            'sstCollected',
            'grossSalesInclTax',
            'totalHutang',
            'debtorsCount',
            'pendingLhdnCount',
            'pendingLhdnAmount',
            'validatedLhdnCount',
            'lowStockProducts',
            'recentExpenses',
            'recentLogins',
            'attentionItems',
            'pnlTakeaway',
            'consolidationBanner'
        ));
    }

    public function consolidateLhdn(Request $request)
    {
        $period = (string) ($request->input('period') ?: now()->format('Y-m'));

        try {
            $batch = $this->consolidationService->createBatch($period, (int) Auth::id());

            return redirect()->route('dashboard')->with(
                'success',
                "LHDN MyInvois Consolidation Complete! {$batch->receipt_count} walk-in receipts (RM ".number_format((float) $batch->total_grand, 2).") submitted under Batch UIN: {$batch->batch_uin}."
            );
        } catch (DomainException $e) {
            return redirect()->route('dashboard')->with('error', $e->getMessage());
        }
    }

    public function exportCsv()
    {
        $orders = Order::with(['customer', 'user', 'items'])->orderBy('created_at', 'desc')->get();
        $filename = 'SME_Hardware_Accounting_Ledger_'.now()->format('Y_m_d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'Order ID',
                'Date',
                'Customer / Contractor',
                'Payment Status',
                'Payment Method',
                'Delivery Mode',
                'LHDN Status',
                'LHDN UIN',
                'Revenue (RM)',
                'Recorded COGS (RM)',
                'Gross Profit (RM)',
            ]);

            foreach ($orders as $order) {
                $orderCogs = $order->items->sum(function ($item) {
                    return $item->quantity * $item->recorded_cost_price;
                });
                $gross = $order->total_amount - $orderCogs;

                fputcsv($file, [
                    '#'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                    $order->created_at->format('Y-m-d H:i'),
                    $order->customer ? $order->customer->name : 'Walk-in Customer',
                    $order->payment_status,
                    $order->payment_method,
                    $order->delivery_type,
                    $order->lhdn_status,
                    $order->lhdn_uin ?? 'N/A',
                    number_format($order->total_amount, 2, '.', ''),
                    number_format($orderCogs, 2, '.', ''),
                    number_format($gross, 2, '.', ''),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function generateAiInsights()
    {
        $result = $this->aiInsights->generate();
        $httpStatus = $result['http_status'] ?? 200;
        unset($result['http_status']);

        return response()->json($result, $httpStatus);
    }

    private function normalizeDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', trim($value));
            if ($parsed === false || $parsed->format('Y-m-d') !== trim($value)) {
                return null;
            }

            return $parsed->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Summarize current vs. previous month gross margin % and OpEx ratio in one plain-English sentence.
     *
     * @param  array{labels?: array<int, string>, revenue?: array<int, float>, cogs?: array<int, float>, opex?: array<int, float>}  $monthlySeries
     */
    private function buildMonthlyPnlTakeaway(array $monthlySeries): string
    {
        $labels = $monthlySeries['labels'] ?? [];
        $revenues = $monthlySeries['revenue'] ?? [];
        $cogsList = $monthlySeries['cogs'] ?? [];
        $opexList = $monthlySeries['opex'] ?? [];

        $count = count($labels);
        if ($count < 2) {
            return 'Monthly P&L comparison will appear once at least two months of ledger data are available.';
        }

        $currIdx = $count - 1;
        $prevIdx = $count - 2;

        $currLabel = (string) ($labels[$currIdx] ?? 'Current Month');
        $prevLabel = (string) ($labels[$prevIdx] ?? 'Previous Month');

        $currRev = (float) ($revenues[$currIdx] ?? 0.0);
        $currCogs = (float) ($cogsList[$currIdx] ?? 0.0);
        $currOpex = (float) ($opexList[$currIdx] ?? 0.0);

        $prevRev = (float) ($revenues[$prevIdx] ?? 0.0);
        $prevCogs = (float) ($cogsList[$prevIdx] ?? 0.0);
        $prevOpex = (float) ($opexList[$prevIdx] ?? 0.0);

        if ($currRev <= 0 && $prevRev <= 0) {
            if ($currOpex > 0) {
                return "{$currLabel} has no recognized net revenue yet, with RM ".number_format($currOpex, 2).' in operating expenses recorded (vs RM '.number_format($prevOpex, 2)." in {$prevLabel}).";
            }

            return "No recognized net revenue or operating expenses recorded for {$currLabel} or {$prevLabel} yet.";
        }

        if ($currRev <= 0 && $prevRev > 0) {
            $prevMargin = (($prevRev - $prevCogs) / $prevRev) * 100;
            $prevOpexRatio = ($prevOpex / $prevRev) * 100;

            return sprintf(
                '%s has no recognized net revenue yet (vs %s gross margin %.1f%% and OpEx ratio %.1f%%).',
                $currLabel,
                $prevLabel,
                $prevMargin,
                $prevOpexRatio
            );
        }

        $currMargin = (($currRev - $currCogs) / $currRev) * 100;
        $currOpexRatio = ($currOpex / $currRev) * 100;

        if ($prevRev <= 0) {
            return sprintf(
                '%s gross margin is %.1f%% with OpEx at %.1f%% of net revenue (no prior-month revenue in %s for comparison).',
                $currLabel,
                $currMargin,
                $currOpexRatio,
                $prevLabel
            );
        }

        $prevMargin = (($prevRev - $prevCogs) / $prevRev) * 100;
        $prevOpexRatio = ($prevOpex / $prevRev) * 100;

        $marginDelta = round($currMargin - $prevMargin, 1);
        $opexDelta = round($currOpexRatio - $prevOpexRatio, 1);

        $marginDeltaText = ($marginDelta >= 0 ? '+' : '').number_format($marginDelta, 1).' pts vs '.$prevLabel;
        $opexDeltaText = ($opexDelta >= 0 ? '+' : '').number_format($opexDelta, 1).' pts vs '.$prevLabel;

        return sprintf(
            '%s gross margin is %.1f%% (%s) with OpEx at %.1f%% of net revenue (%s).',
            $currLabel,
            $currMargin,
            $marginDeltaText,
            $currOpexRatio,
            $opexDeltaText
        );
    }

    /**
     * Surface the LHDN 7-day consolidation deadline banner when unbatched walk-in receipts exist.
     *
     * @return ?array{
     *     period: string,
     *     period_label: string,
     *     deadline_date: string,
     *     deadline_label: string,
     *     status: string,
     *     days_remaining: int,
     *     days_overdue: int,
     *     badge_label: string,
     *     tone: string,
     *     eligible_count: int
     * }
     */
    private function resolveConsolidationBanner(): ?array
    {
        $nowMyt = Carbon::now('Asia/Kuala_Lumpur');
        $prevPeriod = $nowMyt->copy()->subMonth()->format('Y-m');
        $currPeriod = $nowMyt->format('Y-m');

        $prevEligibleCount = $this->consolidationService->getEligibleOrders($prevPeriod)->count();
        if ($prevEligibleCount > 0) {
            return array_merge(
                $this->consolidationService->getDeadlineStatus($prevPeriod, $nowMyt),
                ['eligible_count' => $prevEligibleCount]
            );
        }

        $currEligibleCount = $this->consolidationService->getEligibleOrders($currPeriod)->count();
        if ($currEligibleCount > 0) {
            return array_merge(
                $this->consolidationService->getDeadlineStatus($currPeriod, $nowMyt),
                ['eligible_count' => $currEligibleCount]
            );
        }

        return null;
    }
}
