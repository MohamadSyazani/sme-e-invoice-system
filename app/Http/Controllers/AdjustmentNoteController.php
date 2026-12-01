<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\AdjustmentNoteService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdjustmentNoteController extends Controller
{
    public function __construct(
        private readonly AdjustmentNoteService $adjustmentService,
    ) {}

    public function create(Order $order)
    {
        $order->load(['customer', 'items.product']);

        if (($order->document_type_code ?? '01') !== '01' || ! in_array($order->lhdn_status, ['VALID', 'VALIDATED'], true) || empty($order->lhdn_uuid)) {
            return redirect()
                ->route('invoice.show', $order->id)
                ->with('error', 'Adjustment notes can only be issued against a VALID e-Invoice.');
        }

        return view('invoices.adjustment-create', compact('order'));
    }

    public function store(Request $request, Order $order)
    {
        $validated = $request->validate([
            'document_type_code' => ['required', 'in:02,03,04'],
            'adjustment_reason' => ['required', 'string', 'min:5', 'max:500'],
            'adjustment_amount' => ['nullable', 'numeric', 'gt:0'],
            'restore_stock' => ['nullable', 'boolean'],
            'lines' => ['nullable', 'array'],
            'lines.*.order_item_id' => ['required_with:lines', 'integer'],
            'lines.*.quantity' => ['required_with:lines', 'integer', 'min:0'],
        ]);

        try {
            $note = $this->adjustmentService->issue($order, $validated, (int) Auth::id());

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'note_id' => $note->id,
                    'document_type_code' => $note->document_type_code,
                    'lhdn_status' => $note->lhdn_status,
                    'lhdn_uuid' => $note->lhdn_uuid,
                ]);
            }

            return redirect()
                ->route('invoice.show', $note->id)
                ->with('success', "Adjustment Note (#{$note->id}, Type {$note->document_type_code}) issued and submitted to MyInvois!");
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['adjustment_reason' => $e->getMessage()])
                ->with('error', $e->getMessage());
        }
    }
}
