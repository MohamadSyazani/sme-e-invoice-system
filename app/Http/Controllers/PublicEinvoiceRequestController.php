<?php

namespace App\Http\Controllers;

use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\SupplierProfile;
use App\Services\MalaysianTaxIdValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PublicEinvoiceRequestController extends Controller
{
    public function __construct(
        private readonly MalaysianTaxIdValidator $taxValidator,
    ) {}

    public function show(string $token)
    {
        $order = Order::with(['items.product', 'einvoiceRequest'])
            ->where('claim_token', $token)
            ->firstOrFail();

        $supplier = SupplierProfile::current();
        $existingRequest = $order->einvoiceRequest;
        $isBlocked = in_array($order->lhdn_status, ['CANCELLED', 'CONSOLIDATED'], true);
        $isAlreadyValidated = in_array($order->lhdn_status, ['VALID', 'VALIDATED'], true) && ! empty($order->lhdn_uuid);

        return view('portal.claim', [
            'order' => $order,
            'supplier' => $supplier,
            'existingRequest' => $existingRequest,
            'isBlocked' => $isBlocked,
            'isAlreadyValidated' => $isAlreadyValidated,
            'stateOptions' => MalaysianTaxIdValidator::stateOptions(),
            'idTypeOptions' => MalaysianTaxIdValidator::idTypeOptions(),
        ]);
    }

    public function store(Request $request, string $token)
    {
        $order = Order::where('claim_token', $token)->firstOrFail();

        if (in_array($order->lhdn_status, ['CANCELLED', 'CONSOLIDATED'], true)) {
            $msg = "This POS receipt ({$order->lhdn_status}) is no longer eligible for an individual e-Invoice claim.";
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        if (in_array($order->lhdn_status, ['VALID', 'VALIDATED'], true) && ! empty($order->lhdn_uuid)) {
            $msg = 'An official e-Invoice has already been validated for this receipt.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $hasActiveClaim = EinvoiceRequest::where('order_id', $order->id)
            ->whereIn('status', ['PENDING', 'APPROVED'])
            ->exists();

        if ($hasActiveClaim) {
            $msg = 'An active e-Invoice request has already been submitted for this receipt.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $validator = Validator::make($request->all(), [
            'buyer_name' => ['required', 'string', 'max:150'],
            'buyer_tin' => ['required', 'string', 'max:20'],
            'id_type' => ['required', 'in:BRN,NRIC,PASSPORT,ARMY'],
            'id_value' => ['required', 'string', 'max:30'],
            'buyer_email' => ['nullable', 'email', 'max:150'],
            'buyer_phone' => ['nullable', 'string', 'max:30'],
            'buyer_address' => ['required', 'string', 'max:255'],
            'postcode' => ['required', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:100'],
            'state_code' => ['required', 'string', 'max:5'],
        ]);

        $validator->after(function ($v) use ($request): void {
            $tin = $this->taxValidator->normalizeTin((string) $request->input('buyer_tin'));
            if ($tin === null || ! $this->taxValidator->isValidTin($tin)) {
                $v->errors()->add('buyer_tin', 'Invalid Malaysian LHDN TIN format (e.g. C2584910200 or IG1234567890).');
            }

            $idType = (string) $request->input('id_type', '');
            $idValue = (string) $request->input('id_value', '');
            if ($idType !== '' && ! $this->taxValidator->isValidIdValue($idType, $idValue)) {
                $v->errors()->add('id_value', "Invalid {$idType} format (BRN and NRIC require 12 digits).");
            }

            if (! $this->taxValidator->isValidPostcode((string) $request->input('postcode', ''))) {
                $v->errors()->add('postcode', 'Malaysian postcode must be exactly 5 digits.');
            }

            if (! $this->taxValidator->isValidStateCode((string) $request->input('state_code', ''))) {
                $v->errors()->add('state_code', 'Invalid Malaysian state code.');
            }
        });

        $validated = $validator->validate();
        $idType = strtoupper(trim((string) $validated['id_type']));

        $einvoiceRequest = EinvoiceRequest::create([
            'order_id' => $order->id,
            'claim_token' => $order->claim_token,
            'buyer_name' => trim($validated['buyer_name']),
            'buyer_tin' => (string) $this->taxValidator->normalizeTin($validated['buyer_tin']),
            'id_type' => $idType,
            'id_value' => (string) $this->taxValidator->normalizeIdValue($idType, $validated['id_value']),
            'buyer_email' => ! empty($validated['buyer_email']) ? trim((string) $validated['buyer_email']) : null,
            'buyer_phone' => ! empty($validated['buyer_phone']) ? trim((string) $validated['buyer_phone']) : null,
            'buyer_address' => trim($validated['buyer_address']),
            'postcode' => trim($validated['postcode']),
            'city' => trim($validated['city']),
            'state_code' => trim($validated['state_code']),
            'status' => 'PENDING',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'request_id' => $einvoiceRequest->id,
            ], 201);
        }

        return redirect()
            ->route('portal.claim.show', ['token' => $token])
            ->with('success', 'Your e-Invoice request has been submitted and is pending verification by the store.');
    }
}
