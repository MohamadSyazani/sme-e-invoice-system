<?php

namespace App\Services;

use App\Contracts\MyInvoisGatewayInterface;
use App\Models\Order;
use App\Models\SupplierProfile;
use DomainException;
use Illuminate\Support\Str;

class MockMyInvoisService implements MyInvoisGatewayInterface
{
    public function __construct(
        private readonly MalaysianTaxIdValidator $taxValidator,
    ) {}

    public function validatePayload(Order $order, SupplierProfile $supplier): array
    {
        if ($supplier->simulate_validation_error) {
            $errorCode = $supplier->simulated_error_code ?: 'ERR_SIMULATED_REJECT';

            return [[
                'code' => $errorCode,
                'field' => 'simulator',
                'message' => "Simulated MyInvois validation rejection ({$errorCode}) triggered from Supplier Config.",
            ]];
        }

        $errors = [];
        $order->loadMissing(['customer', 'items.product']);

        if (! $this->taxValidator->isValidTin((string) $supplier->lhdn_tin)) {
            $errors[] = [
                'code' => 'ERR_SUPPLIER_TIN',
                'field' => 'supplier.lhdn_tin',
                'message' => 'Supplier LHDN TIN format is invalid.',
            ];
        }

        if (preg_match('/^\d{5}$/', trim((string) $supplier->msic_code)) !== 1) {
            $errors[] = [
                'code' => 'ERR_SUPPLIER_MSIC',
                'field' => 'supplier.msic_code',
                'message' => 'Supplier MSIC code must be a 5-digit Malaysian industrial classification code.',
            ];
        }

        $customer = $order->customer;
        if (! $customer) {
            $errors[] = [
                'code' => 'ERR_BUYER_TIN_REQUIRED',
                'field' => 'customer_id',
                'message' => 'Individual e-Invoice requires a registered buyer with a valid LHDN TIN.',
            ];
        } else {
            $buyerTin = $this->taxValidator->normalizeTin($customer->lhdn_tin);
            if ($buyerTin === null || ! $this->taxValidator->isValidTin($buyerTin)) {
                $errors[] = [
                    'code' => 'ERR_INVALID_BUYER_TIN',
                    'field' => 'customer.lhdn_tin',
                    'message' => 'Buyer LHDN TIN is missing or invalid.',
                ];
            } elseif ($buyerTin !== MalaysianTaxIdValidator::GENERAL_PUBLIC_TIN) {
                $idType = (string) ($customer->id_type ?? '');
                $idValue = (string) ($customer->id_value ?? '');
                if ($idType === '' || $idValue === '' || ! $this->taxValidator->isValidIdValue($idType, $idValue)) {
                    $errors[] = [
                        'code' => 'ERR_INVALID_BUYER_ID',
                        'field' => 'customer.id_value',
                        'message' => 'Buyer BRN / NRIC / Passport / Army ID is missing or invalid.',
                    ];
                }
            }
        }

        if ($order->items->isEmpty()) {
            $errors[] = [
                'code' => 'ERR_EMPTY_LINES',
                'field' => 'items',
                'message' => 'E-Invoice must contain at least one line item.',
            ];
        } else {
            foreach ($order->items as $index => $item) {
                $code = trim((string) ($item->lhdn_class_code ?: ($item->product?->lhdn_class_code ?: '022')));
                if (preg_match('/^\d{3}$/', $code) !== 1) {
                    $errors[] = [
                        'code' => 'ERR_ITEM_CLASS_CODE',
                        'field' => "items.{$index}.lhdn_class_code",
                        'message' => "Line item #{$item->id} requires a 3-digit LHDN classification code.",
                    ];
                }
            }
        }

        $subtotal = (float) $order->subtotal;
        $discount = (float) $order->discount_amount;
        $tax = (float) $order->tax_amount;
        $total = (float) $order->total_amount;

        if ($subtotal > 0) {
            $expectedTotal = round(max(0, $subtotal - $discount) + $tax, 2);
            if (abs($expectedTotal - $total) > 0.02) {
                $errors[] = [
                    'code' => 'ERR_TAX_MISMATCH',
                    'field' => 'total_amount',
                    'message' => 'Order subtotal, discount, and SST tax do not reconcile with grand total.',
                ];
            }
        }

        return $errors;
    }

    public function submitDocument(Order $order, SupplierProfile $supplier): array
    {
        $errors = $this->validatePayload($order, $supplier);

        if ($errors !== []) {
            return [
                'status' => 'INVALID',
                'uuid' => null,
                'long_id' => null,
                'validated_at' => null,
                'qr_url' => null,
                'errors' => $errors,
            ];
        }

        $uuid = (string) Str::uuid();
        $longId = strtoupper(str_replace('-', '', $uuid)).'-'.strtoupper(Str::random(16));
        $validatedAt = now();

        return [
            'status' => 'VALID',
            'uuid' => $uuid,
            'long_id' => $longId,
            'validated_at' => $validatedAt,
            'qr_url' => route('invoice.verify', ['uuid' => $uuid]),
            'errors' => [],
        ];
    }

    public function cancelDocument(Order $order, string $reason): array
    {
        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5) {
            throw new DomainException('Cancellation reason must be at least 5 characters.');
        }

        if (! in_array($order->lhdn_status, ['VALID', 'VALIDATED'], true)) {
            throw new DomainException('Only validated e-Invoices can be cancelled in MyInvois.');
        }

        if (! $order->canBeCancelled()) {
            throw new DomainException('LHDN 72-hour cancellation window has expired. Issue a Credit Note instead.');
        }

        return [
            'status' => 'CANCELLED',
            'cancelled_at' => now(),
            'reason' => $trimmedReason,
        ];
    }
}
