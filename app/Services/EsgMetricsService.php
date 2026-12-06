<?php

namespace App\Services;

use App\Models\ConsolidatedBatch;
use App\Models\Customer;
use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\ShopExpense;
use App\Models\UserLoginLog;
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
     *     fuel_rm_per_delivery: float,
     *     digital_adoption_rate: float,
     *     diesel_litres_estimated: float,
     *     delivery_co2_kg: float,
     *     active_credit_contractors_count: int,
     *     sme_credit_facility_rm: float,
     *     sme_credit_utilized_rm: float,
     *     public_pii_masked_verified_count: int,
     *     lhdn_compliance_rate: float,
     *     login_audit_events_count: int,
     *     immutable_records_enforced: bool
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
        $dieselPricePerLitre = max(0.01, (float) config('esg.diesel_price_rm_per_litre', 3.00));
        $co2PerDieselLitre = (float) config('esg.co2_kg_per_diesel_litre', 2.68);

        $ordersQuery = Order::query()
            ->withCount('einvoiceRequests')
            ->where(function ($query): void {
                $query->whereNull('lhdn_status')
                    ->orWhere('lhdn_status', '!=', 'CANCELLED');
            });

        if ($start !== null) {
            $ordersQuery->where('created_at', '>=', $start);
        }
        if ($end !== null) {
            $ordersQuery->where('created_at', '<=', $end);
        }

        $nonCancelledOrders = $ordersQuery->get([
            'id',
            'delivery_type',
            'lhdn_status',
            'lhdn_uuid',
            'is_paperless',
            'telegram_dispatched_at',
            'telegram_dispatch_count',
            'pdf_download_count',
        ]);

        $validOrders = $nonCancelledOrders
            ->whereIn('lhdn_status', self::VALID_LHDN_STATUSES)
            ->values();

        $paperlessOrders = $validOrders->filter(fn (Order $order): bool => $this->isPaperlessOrder($order));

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

        $nonCancelledCount = $nonCancelledOrders->count();
        $nonCancelledPaperlessCount = $nonCancelledOrders
            ->filter(fn (Order $order): bool => $this->isPaperlessOrder($order))
            ->count();

        $digitalAdoptionRate = $nonCancelledCount > 0
            ? round(($nonCancelledPaperlessCount / $nonCancelledCount) * 100, 1)
            : 0.0;
        $dieselLitresEstimated = round($fuelExpensesRm / $dieselPricePerLitre, 2);
        $deliveryCo2Kg = round($dieselLitresEstimated * $co2PerDieselLitre, 2);

        $activeContractors = Customer::query()
            ->where('customer_type', 'CONTRACTOR')
            ->where(function ($query): void {
                $query->whereNull('status')
                    ->orWhere('status', 'ACTIVE');
            })
            ->get(['credit_limit', 'current_debt']);

        $activeCreditContractorsCount = $activeContractors
            ->filter(fn (Customer $customer): bool => (float) $customer->credit_limit > 0)
            ->count();
        $smeCreditFacilityRm = round((float) $activeContractors->sum('credit_limit'), 2);
        $smeCreditUtilizedRm = round((float) $activeContractors->sum('current_debt'), 2);
        $publicPiiMaskedVerifiedCount = $validOrders
            ->filter(fn (Order $order): bool => ! empty($order->lhdn_uuid))
            ->count();

        $lhdnComplianceRate = $nonCancelledCount > 0
            ? round(($validOrders->count() / $nonCancelledCount) * 100, 1)
            : 0.0;

        $loginLogsQuery = UserLoginLog::query();
        if ($start !== null) {
            $loginLogsQuery->where('login_at', '>=', $start);
        }
        if ($end !== null) {
            $loginLogsQuery->where('login_at', '<=', $end);
        }
        $loginAuditEventsCount = $loginLogsQuery->count();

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
            'digital_adoption_rate' => $digitalAdoptionRate,
            'diesel_litres_estimated' => $dieselLitresEstimated,
            'delivery_co2_kg' => $deliveryCo2Kg,
            'active_credit_contractors_count' => $activeCreditContractorsCount,
            'sme_credit_facility_rm' => $smeCreditFacilityRm,
            'sme_credit_utilized_rm' => $smeCreditUtilizedRm,
            'public_pii_masked_verified_count' => $publicPiiMaskedVerifiedCount,
            'lhdn_compliance_rate' => $lhdnComplianceRate,
            'login_audit_events_count' => $loginAuditEventsCount,
            'immutable_records_enforced' => true,
        ];
    }

    private function isPaperlessOrder(Order $order): bool
    {
        return (bool) $order->is_paperless === true
            || (int) $order->telegram_dispatch_count > 0
            || $order->telegram_dispatched_at !== null
            || (int) $order->pdf_download_count > 0
            || (int) $order->einvoice_requests_count > 0;
    }
}
