<?php

namespace App\Services;

use App\Contracts\MyInvoisGatewayInterface;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SupplierProfile;
use DomainException;
use Illuminate\Support\Facades\DB;

class AdjustmentNoteService
{
    public function __construct(
        private readonly MyInvoisGatewayInterface $myInvois,
    ) {}

    /**
     * Issue a Credit Note (02), Debit Note (03), or Refund Note (04) linked to a VALID invoice.
     *
     * @param  array<string, mixed>  $payload
     */
    public function issue(Order $parentOrder, array $payload, int $userId): Order
    {
        $parentOrder->loadMissing(['customer', 'items.product']);

        if (($parentOrder->document_type_code ?? '01') !== '01') {
            throw new DomainException('Adjustment notes can only be issued against an original Invoice (01).');
        }

        if (! in_array($parentOrder->lhdn_status, ['VALID', 'VALIDATED'], true) || empty($parentOrder->lhdn_uuid)) {
            throw new DomainException('Parent invoice must be VALID with an LHDN UUID before issuing an adjustment note.');
        }

        $docType = (string) ($payload['document_type_code'] ?? '');
        if (! in_array($docType, ['02', '03', '04'], true)) {
            throw new DomainException('Invalid adjustment note type. Expected 02, 03, or 04.');
        }

        $reason = trim((string) ($payload['adjustment_reason'] ?? ''));
        if (mb_strlen($reason) < 5) {
            throw new DomainException('Adjustment reason must be at least 5 characters.');
        }

        $restoreStock = (bool) ($payload['restore_stock'] ?? false);
        $resolvedLines = $this->buildAdjustmentLines($parentOrder, $payload);

        $subtotal = round((float) collect($resolvedLines)->sum('subtotal'), 2);
        $taxAmount = round((float) collect($resolvedLines)->sum('tax_amount'), 2);
        $totalAmount = round($subtotal + $taxAmount, 2);

        if ($totalAmount <= 0) {
            throw new DomainException('Adjustment note total must be greater than RM 0.00.');
        }

        if (in_array($docType, ['02', '04'], true) && $totalAmount > ((float) $parentOrder->total_amount + 0.01)) {
            throw new DomainException('Credit or Refund Note total cannot exceed the original validated invoice amount (RM '.number_format((float) $parentOrder->total_amount, 2).').');
        }

        $supplier = SupplierProfile::current();

        return DB::transaction(function () use (
            $parentOrder,
            $docType,
            $reason,
            $restoreStock,
            $resolvedLines,
            $subtotal,
            $taxAmount,
            $totalAmount,
            $userId,
            $supplier
        ): Order {
            $note = Order::create([
                'user_id' => $userId,
                'customer_id' => $parentOrder->customer_id,
                'subtotal' => $subtotal,
                'discount_amount' => 0.00,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'points_earned' => 0,
                'points_redeemed' => 0,
                'payment_method' => $parentOrder->payment_method,
                'payment_status' => $parentOrder->payment_status,
                'delivery_type' => 'COUNTER_PICKUP',
                'delivery_address' => null,
                'invoice_type' => 'LHDN_EINVOICE',
                'document_type_code' => $docType,
                'original_order_id' => $parentOrder->id,
                'original_lhdn_uuid' => $parentOrder->lhdn_uuid,
                'adjustment_reason' => $reason,
                'lhdn_status' => 'DRAFT',
                'is_paperless' => true,
            ]);

            foreach ($resolvedLines as $line) {
                OrderItem::create([
                    'order_id' => $note->id,
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_sold' => $line['unit_sold'],
                    'recorded_cost_price' => $line['recorded_cost_price'],
                    'lhdn_class_code' => $line['lhdn_class_code'],
                    'sst_rate' => $line['sst_rate'],
                    'tax_amount' => $line['tax_amount'],
                    'unit_price' => $line['unit_price'],
                    'subtotal' => $line['subtotal'],
                ]);

                if ($restoreStock && in_array($docType, ['02', '04'], true) && $line['stock_restore_qty'] > 0) {
                    $product = Product::lockForUpdate()->find($line['product_id']);
                    if ($product) {
                        $product->increment('stock_quantity', $line['stock_restore_qty']);
                    }
                }
            }

            if ($docType === '02' && $parentOrder->payment_status === 'CREDIT_HUTANG' && $parentOrder->customer_id) {
                $customer = Customer::lockForUpdate()->find($parentOrder->customer_id);
                if ($customer && (float) $customer->current_debt > 0) {
                    $reduction = min((float) $customer->current_debt, $totalAmount);
                    $customer->decrement('current_debt', $reduction);
                }
            }

            $note->load(['customer', 'items.product']);
            $submission = $this->myInvois->submitDocument($note, $supplier);

            $note->update([
                'lhdn_status' => $submission['status'],
                'lhdn_uuid' => $submission['uuid'],
                'lhdn_uin' => $submission['uuid'],
                'lhdn_long_id' => $submission['long_id'],
                'lhdn_validated_at' => $submission['validated_at'],
                'lhdn_errors' => $submission['errors'] !== [] ? $submission['errors'] : null,
            ]);

            return $note->fresh(['customer', 'user', 'items.product', 'originalOrder']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, array<string, mixed>>
     */
    private function buildAdjustmentLines(Order $parentOrder, array $payload): array
    {
        $submittedLines = collect($payload['lines'] ?? [])
            ->filter(fn ($row): bool => is_array($row) && (int) ($row['quantity'] ?? 0) > 0)
            ->values();

        $docType = (string) $payload['document_type_code'];

        if ($submittedLines->isNotEmpty()) {
            $lines = [];
            foreach ($submittedLines as $row) {
                /** @var OrderItem|null $parentItem */
                $parentItem = $parentOrder->items->firstWhere('id', (int) ($row['order_item_id'] ?? 0));
                if (! $parentItem) {
                    throw new DomainException('Invalid line item referenced for adjustment note.');
                }

                $qty = (int) $row['quantity'];
                if (in_array($docType, ['02', '04'], true) && $qty > $parentItem->quantity) {
                    throw new DomainException("Return quantity ({$qty}) exceeds original quantity ({$parentItem->quantity}).");
                }

                $unitPrice = (float) $parentItem->unit_price;
                $lineSubtotal = round($qty * $unitPrice, 2);
                $sstRate = (float) $parentItem->sst_rate;
                $lineTax = $sstRate > 0 ? round($lineSubtotal * ($sstRate / 100), 2) : 0.00;

                $product = $parentItem->product;
                $conversion = 1;
                if ($product && $product->bulk_unit_type && $parentItem->unit_sold === $product->bulk_unit_type && (int) $product->bulk_conversion_rate > 1) {
                    $conversion = (int) $product->bulk_conversion_rate;
                }

                $lines[] = [
                    'product_id' => $parentItem->product_id,
                    'quantity' => $qty,
                    'unit_sold' => $parentItem->unit_sold ?: 'PIECE',
                    'recorded_cost_price' => (float) $parentItem->recorded_cost_price,
                    'lhdn_class_code' => $parentItem->lhdn_class_code ?: ($product?->lhdn_class_code ?: '022'),
                    'sst_rate' => $sstRate,
                    'tax_amount' => $lineTax,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                    'stock_restore_qty' => $qty * $conversion,
                ];
            }

            return $lines;
        }

        $flatAmount = round((float) ($payload['adjustment_amount'] ?? 0), 2);
        if ($flatAmount <= 0) {
            throw new DomainException('Specify either line item quantities or a positive adjustment amount.');
        }

        /** @var OrderItem $anchorItem */
        $anchorItem = $parentOrder->items->first();
        $sstRate = (float) ($anchorItem->sst_rate ?? 0);

        if (in_array($docType, ['02', '04'], true) && abs($flatAmount - (float) $parentOrder->total_amount) <= 0.01 && (float) $parentOrder->subtotal > 0) {
            $lineSubtotal = (float) $parentOrder->subtotal;
            $lineTax = (float) $parentOrder->tax_amount;
        } else {
            $lineSubtotal = $flatAmount;
            $lineTax = $sstRate > 0 ? round($lineSubtotal * ($sstRate / 100), 2) : 0.00;
        }

        return [[
            'product_id' => $anchorItem->product_id,
            'quantity' => 1,
            'unit_sold' => $anchorItem->unit_sold ?: 'PIECE',
            'recorded_cost_price' => (float) $anchorItem->recorded_cost_price,
            'lhdn_class_code' => $anchorItem->lhdn_class_code ?: ($anchorItem->product?->lhdn_class_code ?: '022'),
            'sst_rate' => $sstRate,
            'tax_amount' => $lineTax,
            'unit_price' => $lineSubtotal,
            'subtotal' => $lineSubtotal,
            'stock_restore_qty' => 0,
        ]];
    }
}
