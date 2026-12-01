<?php

namespace App\Contracts;

use App\Models\Order;
use App\Models\SupplierProfile;

interface MyInvoisGatewayInterface
{
    /**
     * Validate an order and supplier tax profile against local MyInvois schema rules.
     *
     * @return array<int, array{code: string, field: string, message: string}>
     */
    public function validatePayload(Order $order, SupplierProfile $supplier): array;

    /**
     * Submit an order document to the MyInvois gateway and return validation metadata.
     *
     * @return array{
     *     status: string,
     *     uuid: ?string,
     *     long_id: ?string,
     *     validated_at: ?\Illuminate\Support\Carbon,
     *     qr_url: ?string,
     *     errors: array<int, array{code: string, field: string, message: string}>
     * }
     */
    public function submitDocument(Order $order, SupplierProfile $supplier): array;

    /**
     * Cancel a validated e-Invoice within the permitted 72-hour window.
     *
     * @return array{status: string, cancelled_at: \Illuminate\Support\Carbon, reason: string}
     */
    public function cancelDocument(Order $order, string $reason): array;
}
