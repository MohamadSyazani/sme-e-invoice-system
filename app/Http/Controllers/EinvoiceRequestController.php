<?php

namespace App\Http\Controllers;

use App\Contracts\MyInvoisGatewayInterface;
use App\Models\Customer;
use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\SupplierProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EinvoiceRequestController extends Controller
{
    public function __construct(
        private readonly MyInvoisGatewayInterface $myInvois,
    ) {}

    public function index(Request $request)
    {
        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));
        if (! in_array($statusFilter, ['ALL', 'PENDING', 'APPROVED', 'REJECTED'], true)) {
            $statusFilter = 'ALL';
        }

        $query = EinvoiceRequest::with(['order', 'processor'])->orderBy('created_at', 'desc');
        if ($statusFilter !== 'ALL') {
            $query->where('status', $statusFilter);
        }

        $requests = $query->get();
        $pendingCount = EinvoiceRequest::where('status', 'PENDING')->count();

        return view('customers.einvoice-requests', compact('requests', 'statusFilter', 'pendingCount'));
    }

    public function approve(Request $request, EinvoiceRequest $einvoiceRequest)
    {
        if ($einvoiceRequest->status !== 'PENDING') {
            $msg = 'Only PENDING e-Invoice requests can be approved.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $supplier = SupplierProfile::current();

        $result = DB::transaction(function () use ($einvoiceRequest, $supplier): array {
            /** @var Order $order */
            $order = Order::lockForUpdate()->with(['items.product'])->findOrFail($einvoiceRequest->order_id);

            $customer = Customer::where('lhdn_tin', $einvoiceRequest->buyer_tin)
                ->where('id_value', $einvoiceRequest->id_value)
                ->first();

            if (! $customer && ! empty($einvoiceRequest->buyer_phone)) {
                $candidate = Customer::where('phone', $einvoiceRequest->buyer_phone)->first();
                if ($candidate && ! $candidate->isDefaultWalkIn()) {
                    $customer = $candidate;
                }
            }

            $taxAttributes = [
                'name' => $einvoiceRequest->buyer_name,
                'email' => $einvoiceRequest->buyer_email,
                'lhdn_tin' => $einvoiceRequest->buyer_tin,
                'id_type' => $einvoiceRequest->id_type,
                'id_value' => $einvoiceRequest->id_value,
                'address_line' => $einvoiceRequest->buyer_address,
                'postcode' => $einvoiceRequest->postcode,
                'city' => $einvoiceRequest->city,
                'state_code' => $einvoiceRequest->state_code,
                'status' => 'ACTIVE',
            ];

            if ($customer) {
                $customer->update($taxAttributes);
            } else {
                $phone = $einvoiceRequest->buyer_phone;
                if (empty($phone) || Customer::where('phone', $phone)->exists()) {
                    $phone = 'PORTAL-'.$einvoiceRequest->order_id.'-'.substr(md5((string) $einvoiceRequest->claim_token), 0, 6);
                }

                $customer = Customer::create(array_merge($taxAttributes, [
                    'phone' => $phone,
                    'customer_type' => $einvoiceRequest->id_type === 'BRN' ? 'CONTRACTOR' : 'WALK_IN',
                    'credit_limit' => 0.00,
                    'current_debt' => 0.00,
                    'loyalty_points' => 0,
                ]));
            }

            $order->customer_id = $customer->id;
            $order->invoice_type = 'LHDN_EINVOICE';
            $order->save();
            $order->load(['customer', 'items.product']);

            $submission = $this->myInvois->submitDocument($order, $supplier);

            $order->update([
                'lhdn_status' => $submission['status'],
                'lhdn_uuid' => $submission['uuid'],
                'lhdn_uin' => $submission['uuid'],
                'lhdn_long_id' => $submission['long_id'],
                'lhdn_validated_at' => $submission['validated_at'],
                'lhdn_errors' => $submission['errors'] !== [] ? $submission['errors'] : null,
            ]);

            if ($submission['status'] === 'VALID') {
                $einvoiceRequest->update([
                    'status' => 'APPROVED',
                    'processed_by' => Auth::id(),
                    'processed_at' => now(),
                ]);
            }

            return [
                'order' => $order->fresh(),
                'submission' => $submission,
            ];
        });

        if ($result['submission']['status'] !== 'VALID') {
            $msg = 'MyInvois validation failed during approval. Please check Supplier Simulator settings or buyer details.';
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $msg,
                    'errors' => $result['submission']['errors'],
                ], 422);
            }

            return back()->with('error', $msg);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'lhdn_status' => 'VALID',
                'lhdn_uuid' => $result['order']->lhdn_uuid,
            ]);
        }

        return redirect()
            ->route('customers.einvoice-requests.index')
            ->with('success', "Claim approved and e-Invoice validated (UUID: {$result['order']->lhdn_uuid}).");
    }

    public function reject(Request $request, EinvoiceRequest $einvoiceRequest)
    {
        if ($einvoiceRequest->status !== 'PENDING') {
            $msg = 'Only PENDING e-Invoice requests can be rejected.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $einvoiceRequest->update([
            'status' => 'REJECTED',
            'rejection_reason' => trim($validated['rejection_reason']),
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'request_status' => 'REJECTED']);
        }

        return redirect()
            ->route('customers.einvoice-requests.index')
            ->with('success', 'Self-service e-Invoice request rejected.');
    }
}
