<?php

namespace App\Http\Controllers;

use App\Models\ConsolidatedBatch;
use App\Services\ConsolidatedEinvoiceService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConsolidatedEinvoiceController extends Controller
{
    public function __construct(
        private readonly ConsolidatedEinvoiceService $consolidationService,
    ) {}

    public function index(Request $request)
    {
        $period = (string) $request->query('period', now()->format('Y-m'));
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) !== 1) {
            $period = now()->format('Y-m');
        }

        $eligibleOrders = $this->consolidationService->getEligibleOrders($period);
        $eligibleSubtotal = round((float) $eligibleOrders->sum(
            fn ($o): float => ((float) $o->subtotal) > 0 ? (float) $o->subtotal : (float) $o->total_amount
        ), 2);
        $eligibleTax = round((float) $eligibleOrders->sum('tax_amount'), 2);
        $eligibleGrand = round((float) $eligibleOrders->sum('total_amount'), 2);

        $batches = ConsolidatedBatch::with('submitter')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $deadlineStatus = $this->consolidationService->getDeadlineStatus($period);

        return view('consolidation.index', compact(
            'period',
            'eligibleOrders',
            'eligibleSubtotal',
            'eligibleTax',
            'eligibleGrand',
            'batches',
            'deadlineStatus'
        ));
    }

    public function submit(Request $request)
    {
        $validated = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        try {
            $batch = $this->consolidationService->createBatch((string) $validated['period'], (int) Auth::id());

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'batch_id' => $batch->id,
                    'batch_uin' => $batch->batch_uin,
                    'receipt_count' => $batch->receipt_count,
                ]);
            }

            return redirect()
                ->route('consolidation.index', ['period' => $validated['period']])
                ->with('success', "Consolidated E-Invoice Batch {$batch->batch_uin} submitted ({$batch->receipt_count} receipts, RM ".number_format((float) $batch->total_grand, 2).').');
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }

            return redirect()
                ->route('consolidation.index', ['period' => $validated['period']])
                ->with('error', $e->getMessage());
        }
    }

    public function ubl(Request $request, ConsolidatedBatch $batch)
    {
        $format = strtolower((string) $request->query('format', 'json'));

        if ($format === 'xml') {
            $xml = (string) $this->consolidationService->exportBatchUbl($batch, 'xml');
            $filename = "Consolidated_{$batch->batch_period}_{$batch->id}.xml";

            return response($xml, 200, [
                'Content-Type' => 'application/xml; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $json = json_encode($this->consolidationService->exportBatchUbl($batch, 'json'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $filename = "Consolidated_{$batch->batch_period}_{$batch->id}.json";

        return response((string) $json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
