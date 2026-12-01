<?php

namespace App\Http\Controllers;

use App\Models\Customer;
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
            'recentLogins'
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
}
