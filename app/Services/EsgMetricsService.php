<?php

namespace App\Services;

use App\Models\ConsolidatedBatch;
use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\ShopExpense;
use Carbon\Carbon;

class EsgMetricsService
{
    /**
     * Valid/completed LHDN statuses eligible for paperless ESG savings attribution.
     *
     * @var array<int, string>
     */
    private const VALID_LHDN_STATUSES = ['VALID', 'VALIDATED', 'CONSOLIDATED'];

    /**
     * Compute Track 2 paperless & green ESG metrics from live database telemetry.
     *
     * @return array{
     *     paperless_orders_count: int,
     *     counter_paperless_count: int,
     *     site_delivery_paperless_count: int,
     *     site_delivery_orders_count: int,
     *     telegram_dispatches_count: int,
     *     self_service_claims_count: int,
     *     consolidated_receipts_count: int,
     *     sheets_saved: int,
     *     rm_printing_saved: float,
     *     co2_kg_avoided: float,
     *     trees_preserved: float,
     *     fuel_expenses_rm: float,
     *     fuel_rm_per_delivery: float
     * }
     */
    public function compute(?string $startDate = null, ?string $endDate = null): array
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

        $sheetsPerCounter = (int) config('esg.sheets_per_counter_order', 2);
        $sheetsPerDelivery = (int) config('esg.sheets_per_site_delivery', 3);
        $rmPerSheet = (float) config('esg.printing_cost_per_sheet_rm', 0.20);
        $co2PerSheet = (float) config('esg.co2_kg_per_sheet', 0.00464);
        $sheetsPerTree = max(1, (int) config('esg.sheets_per_tree', 8333));

        $ordersQuery = Order::query()
            ->withCount('einvoiceRequests')
            ->whereIn('lhdn_status', self::VALID_LHDN_STATUSES);

        if ($start !== null) {
            $ordersQuery->where('created_at', '>=', $start);
        }
        if ($end !== null) {
            $ordersQuery->where('created_at', '<=', $end);
        }

        $validOrders = $ordersQuery->get([
            'id',
            'delivery_type',
            'lhdn_status',
            'is_paperless',
            'telegram_dispatched_at',
            'telegram_dispatch_count',
            'pdf_download_count',
        ]);

        $paperlessOrders = $validOrders->filter(function (Order $order): bool {
            return (bool) $order->is_paperless === true
                || (int) $order->telegram_dispatch_count > 0
                || $order->telegram_dispatched_at !== null
                || (int) $order->pdf_download_count > 0
                || (int) $order->einvoice_requests_count > 0;
        });

        $siteDeliveryPaperless = $paperlessOrders->where('delivery_type', 'SITE_DELIVERY')->count();
        $counterPaperless = $paperlessOrders->count() - $siteDeliveryPaperless;
        $paperlessOrdersCount = $paperlessOrders->count();
        $siteDeliveryOrdersCount = $validOrders->where('delivery_type', 'SITE_DELIVERY')->count();

        $telegramDispatchesCount = (int) $validOrders->sum(function (Order $order): int {
            return max((int) $order->telegram_dispatch_count, $order->telegram_dispatched_at !== null ? 1 : 0);
        });

        $claimsQuery = EinvoiceRequest::query()->whereIn('status', ['PENDING', 'APPROVED']);
        if ($start !== null) {
            $claimsQuery->where('created_at', '>=', $start);
        }
        if ($end !== null) {
            $claimsQuery->where('created_at', '<=', $end);
        }
        $selfServiceClaimsCount = $claimsQuery->count();

        $consolidatedOrdersCount = $validOrders->where('lhdn_status', 'CONSOLIDATED')->count();
        $batchQuery = ConsolidatedBatch::query();
        if ($start !== null) {
            $batchQuery->where('submitted_at', '>=', $start);
        }
        if ($end !== null) {
            $batchQuery->where('submitted_at', '<=', $end);
        }
        $batchReceiptSum = (int) $batchQuery->sum('receipt_count');
        $consolidatedReceiptsCount = max($consolidatedOrdersCount, $batchReceiptSum);

        $sheetsSaved = ($counterPaperless * $sheetsPerCounter) + ($siteDeliveryPaperless * $sheetsPerDelivery);
        $rmPrintingSaved = round($sheetsSaved * $rmPerSheet, 2);
        $co2KgAvoided = round($sheetsSaved * $co2PerSheet, 3);
        $treesPreserved = round($sheetsSaved / $sheetsPerTree, 4);

        $fuelQuery = ShopExpense::query()->where('category', 'TRANSPORT_FUEL');
        if ($start !== null) {
            $fuelQuery->where('expense_date', '>=', $start->toDateString());
        }
        if ($end !== null) {
            $fuelQuery->where('expense_date', '<=', $end->toDateString());
        }
        $fuelExpensesRm = round((float) $fuelQuery->sum('amount'), 2);
        $fuelRmPerDelivery = $siteDeliveryOrdersCount > 0
            ? round($fuelExpensesRm / $siteDeliveryOrdersCount, 2)
            : 0.0;

        return [
            'paperless_orders_count' => $paperlessOrdersCount,
            'counter_paperless_count' => $counterPaperless,
            'site_delivery_paperless_count' => $siteDeliveryPaperless,
            'site_delivery_orders_count' => $siteDeliveryOrdersCount,
            'telegram_dispatches_count' => $telegramDispatchesCount,
            'self_service_claims_count' => $selfServiceClaimsCount,
            'consolidated_receipts_count' => $consolidatedReceiptsCount,
            'sheets_saved' => $sheetsSaved,
            'rm_printing_saved' => $rmPrintingSaved,
            'co2_kg_avoided' => $co2KgAvoided,
            'trees_preserved' => $treesPreserved,
            'fuel_expenses_rm' => $fuelExpensesRm,
            'fuel_rm_per_delivery' => $fuelRmPerDelivery,
        ];
    }
}
