<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\SupplierProfile;

class PublicVerificationController extends Controller
{
    public function show(string $uuid)
    {
        $order = Order::with(['customer', 'items'])
            ->where('lhdn_uuid', $uuid)
            ->firstOrFail();

        $supplier = SupplierProfile::current();
        $buyerName = $order->customer ? $this->maskName($order->customer->name) : 'Walk-In Customer';
        $buyerTin = $order->customer && $order->customer->lhdn_tin
            ? $this->maskTin($order->customer->lhdn_tin)
            : 'EI00000000010';

        return view('invoices.verify', [
            'order' => $order,
            'supplier' => $supplier,
            'maskedBuyerName' => $buyerName,
            'maskedBuyerTin' => $buyerTin,
        ]);
    }

    private function maskName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        return collect($parts)->map(function (string $word): string {
            $len = mb_strlen($word);
            if ($len <= 2) {
                return str_repeat('*', $len);
            }

            return mb_substr($word, 0, 2).str_repeat('*', max(1, $len - 2));
        })->implode(' ');
    }

    private function maskTin(string $tin): string
    {
        $trimmed = strtoupper(trim($tin));
        $len = strlen($trimmed);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($trimmed, 0, 2).str_repeat('*', $len - 4).substr($trimmed, -2);
    }
}
