<?php

namespace App\Http\Controllers;

use App\Contracts\MyInvoisGatewayInterface;
use App\Models\Order;
use App\Models\SupplierProfile;
use App\Services\InvoicePdfService;
use App\Services\UblBuilderService;
use DomainException;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly MyInvoisGatewayInterface $myInvois,
        private readonly UblBuilderService $ublBuilder,
        private readonly InvoicePdfService $pdfService,
    ) {}

    public function index(Request $request)
    {
        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));
        $allowed = ['ALL', 'VALID', 'INVALID', 'DRAFT', 'NEEDS_ACTION', 'PENDING_CONSOLIDATION', 'CONSOLIDATED', 'CANCELLED'];
        if (! in_array($statusFilter, $allowed, true)) {
            $statusFilter = 'ALL';
        }

        $query = Order::with(['customer', 'user', 'items'])->orderBy('created_at', 'desc');

        if ($statusFilter === 'VALID') {
            $query->whereIn('lhdn_status', ['VALID', 'VALIDATED']);
        } elseif ($statusFilter === 'NEEDS_ACTION') {
            $query->whereIn('lhdn_status', ['INVALID', 'DRAFT']);
        } elseif ($statusFilter !== 'ALL') {
            $query->where('lhdn_status', $statusFilter);
        }

        $orders = $query->get();

        return view('invoices.index', compact('orders', 'statusFilter'));
    }

    public function show($id)
    {
        $order = Order::with(['items.product', 'customer', 'user', 'adjustmentNotes', 'originalOrder'])->findOrFail($id);
        $qrTargetUrl = $this->pdfService->qrTargetUrl($order);
        $qrDataUri = $this->pdfService->qrCodeDataUri($order);

        return view('invoices.show', compact('order', 'qrDataUri', 'qrTargetUrl'));
    }

    public function downloadPdf(Order $order)
    {
        return $this->pdfService->downloadResponse($order);
    }

    public function downloadUbl(Request $request, Order $order)
    {
        $format = strtolower((string) $request->query('format', 'json'));
        $supplier = SupplierProfile::current();
        $paddedId = str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);

        if ($format === 'xml') {
            $xml = $this->ublBuilder->toXml($order, $supplier);
            $filename = "UBL_{$paddedId}.xml";

            return response($xml, 200, [
                'Content-Type' => 'application/xml; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $json = json_encode($this->ublBuilder->toJson($order, $supplier), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $filename = "UBL_{$paddedId}.json";

        return response((string) $json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function resubmit(Request $request, Order $order)
    {
        if (! in_array($order->lhdn_status, ['DRAFT', 'INVALID', 'PENDING_CONSOLIDATION'], true)) {
            $msg = 'Only DRAFT, INVALID, or pending orders can be submitted to MyInvois.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'raw_ai_prompt' => ['nullable', 'string', 'max:2000'],
        ]);

        if (array_key_exists('customer_id', $validated)) {
            $order->customer_id = $validated['customer_id'];
        }
        if (array_key_exists('raw_ai_prompt', $validated)) {
            $order->raw_ai_prompt = $validated['raw_ai_prompt'];
        }
        $order->save();

        $order->load(['customer', 'items.product']);
        $supplier = SupplierProfile::current();
        $result = $this->myInvois->submitDocument($order, $supplier);

        $order->update([
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => $result['status'],
            'lhdn_uuid' => $result['uuid'],
            'lhdn_uin' => $result['uuid'],
            'lhdn_long_id' => $result['long_id'],
            'lhdn_validated_at' => $result['validated_at'],
            'lhdn_errors' => $result['errors'] !== [] ? $result['errors'] : null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $result['status'] === 'VALID' ? 'success' : 'error',
                'lhdn_status' => $result['status'],
                'lhdn_uuid' => $result['uuid'],
                'errors' => $result['errors'],
            ], $result['status'] === 'VALID' ? 200 : 422);
        }

        if ($result['status'] === 'VALID') {
            return redirect()
                ->route('invoice.show', $order->id)
                ->with('success', "MyInvois Validated! UUID: {$result['uuid']}");
        }

        return redirect()
            ->route('invoice.show', $order->id)
            ->with('error', 'MyInvois validation rejected this e-Invoice. Review errors below and resubmit.');
    }

    public function cancel(Request $request, Order $order)
    {
        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $result = $this->myInvois->cancelDocument($order, (string) $validated['cancellation_reason']);

            $order->update([
                'lhdn_status' => $result['status'],
                'lhdn_cancelled_at' => $result['cancelled_at'],
                'cancellation_reason' => $result['reason'],
            ]);

            if ($request->expectsJson()) {
                return response()->json(['status' => 'success', 'lhdn_status' => 'CANCELLED']);
            }

            return redirect()
                ->route('invoice.show', $order->id)
                ->with('success', 'E-Invoice cancelled in local MyInvois simulator.');
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }

            return back()
                ->withErrors(['cancellation_reason' => $e->getMessage()])
                ->with('error', $e->getMessage());
        }
    }

    public function report(Request $request)
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $query = Order::with(['customer', 'user'])->orderBy('created_at', 'desc');

        if (! empty($validated['date_from'])) {
            $query->whereDate('created_at', '>=', $validated['date_from']);
        }
        if (! empty($validated['date_to'])) {
            $query->whereDate('created_at', '<=', $validated['date_to']);
        }

        $orders = $query->get();

        if ($request->query('export') === 'csv') {
            $filename = 'Daily_POS_EInvoice_Report_'.now()->format('Y_m_d_His').'.csv';

            return response()->stream(function () use ($orders): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'Order ID',
                    'Date',
                    'Buyer',
                    'Invoice Type',
                    'LHDN Status',
                    'LHDN UUID',
                    'Subtotal (RM)',
                    'Discount (RM)',
                    'SST Tax (RM)',
                    'Grand Total (RM)',
                ]);

                foreach ($orders as $order) {
                    fputcsv($handle, [
                        '#'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                        $order->created_at ? $order->created_at->format('Y-m-d H:i:s') : '-',
                        $order->customer->name ?? 'Walk-in Customer',
                        $order->invoice_type,
                        $order->lhdn_status,
                        $order->lhdn_uuid ?? ($order->lhdn_uin ?? '-'),
                        number_format((float) $order->subtotal, 2, '.', ''),
                        number_format((float) $order->discount_amount, 2, '.', ''),
                        number_format((float) $order->tax_amount, 2, '.', ''),
                        number_format((float) $order->total_amount, 2, '.', ''),
                    ]);
                }

                fclose($handle);
            }, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $activeOrders = $orders->where('lhdn_status', '!=', 'CANCELLED');
        $totalOrders = $orders->count();
        $totalSales = round((float) $activeOrders->sum('total_amount'), 2);
        $totalSstCollected = round((float) $activeOrders->sum('tax_amount'), 2);

        $buckets = ['VALID', 'INVALID', 'DRAFT', 'PENDING_CONSOLIDATION', 'CONSOLIDATED', 'CANCELLED'];
        $statusBreakdown = collect($buckets)->mapWithKeys(function (string $bucket) use ($orders): array {
            $matched = $bucket === 'VALID'
                ? $orders->whereIn('lhdn_status', ['VALID', 'VALIDATED'])
                : $orders->where('lhdn_status', $bucket);

            return [
                $bucket => [
                    'count' => $matched->count(),
                    'amount' => round((float) $matched->sum('total_amount'), 2),
                ],
            ];
        })->all();

        return view('invoices.report', [
            'orders' => $orders,
            'totalOrders' => $totalOrders,
            'totalSales' => $totalSales,
            'totalSstCollected' => $totalSstCollected,
            'statusBreakdown' => $statusBreakdown,
            'filters' => [
                'date_from' => $validated['date_from'] ?? '',
                'date_to' => $validated['date_to'] ?? '',
            ],
        ]);
    }
}
