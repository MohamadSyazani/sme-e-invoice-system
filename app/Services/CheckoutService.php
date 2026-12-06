<?php

namespace App\Services;

use App\Contracts\MyInvoisGatewayInterface;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SupplierProfile;
use Exception;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CheckoutService
{
    public function __construct(
        private readonly LoyaltyService $loyaltyService,
        private readonly MyInvoisGatewayInterface $myInvois,
    ) {}

    /**
     * Execute an atomic POS checkout with stock locking, SST, loyalty, and local MyInvois submission.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<int, array{id: int, qty: int, price: float, sale_mode: string}>  $cart
     */
    public function process(array $validated, array $cart, int $userId): Order
    {
        $customerId = $validated['customer_id'] ?? null;
        $paymentStatus = $validated['payment_status'];
        $paymentMethod = $validated['payment_method'];
        $deliveryType = $validated['delivery_type'];
        $deliveryAddress = isset($validated['delivery_address']) ? trim((string) $validated['delivery_address']) : null;
        $invoiceType = $validated['invoice_type'];
        $saveAsDraft = (bool) ($validated['save_as_draft'] ?? false);
        $requestedRedeemPoints = (int) ($validated['redeem_points'] ?? 0);
        $rawAiPrompt = $validated['raw_ai_prompt'] ?? null;
        $customTelegramChatId = trim((string) ($validated['telegram_chat_id'] ?? ''));

        if ($deliveryType === 'SITE_DELIVERY' && empty($deliveryAddress)) {
            throw new Exception('Site Delivery requires a valid construction site address for the Lorry DO.');
        }

        $supplier = SupplierProfile::current();

        return DB::transaction(function () use (
            $cart,
            $userId,
            $customerId,
            $paymentStatus,
            $paymentMethod,
            $deliveryType,
            $deliveryAddress,
            $invoiceType,
            $saveAsDraft,
            $requestedRedeemPoints,
            $rawAiPrompt,
            $customTelegramChatId,
            $supplier
        ): Order {
            $subtotal = 0.0;
            $taxAmount = 0.0;
            $customer = null;

            if (! empty($customerId)) {
                $customer = Customer::lockForUpdate()->findOrFail($customerId);
                if ($customTelegramChatId !== '' && $customer->telegram_chat_id !== $customTelegramChatId) {
                    $customer->telegram_chat_id = $customTelegramChatId;
                    $customer->save();
                }
            }

            if ($paymentStatus === 'CREDIT_HUTANG' && ! $customer) {
                throw new Exception('Credit (Hutang) checkout requires selecting a registered Contractor account.');
            }

            $order = Order::create([
                'user_id' => $userId,
                'customer_id' => $customer ? $customer->id : null,
                'subtotal' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => 0,
                'points_earned' => 0,
                'points_redeemed' => 0,
                'payment_method' => $paymentStatus === 'CREDIT_HUTANG' ? 'CREDIT_TERM' : $paymentMethod,
                'payment_status' => $paymentStatus,
                'delivery_type' => $deliveryType,
                'delivery_address' => $deliveryType === 'SITE_DELIVERY' ? $deliveryAddress : null,
                'invoice_type' => $invoiceType,
                'document_type_code' => '01',
                'lhdn_status' => 'PENDING_CONSOLIDATION',
                'is_paperless' => true,
                'raw_ai_prompt' => $rawAiPrompt,
            ]);

            foreach ($cart as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['id']);
                $saleMode = $item['sale_mode'];
                $qty = $item['qty'];
                $negotiatedPrice = round((float) $item['price'], 2);

                if ($saleMode === 'BULK' && $product->bulk_unit_type && $product->bulk_conversion_rate > 1) {
                    $unitSold = $product->bulk_unit_type;
                    $conversionRate = (int) $product->bulk_conversion_rate;
                    $rawStockDeduction = $qty * $conversionRate;
                    $unitCostSnapshot = round($product->supplier_cost_price * $conversionRate, 2);
                    $minSafePrice = round($unitCostSnapshot * 1.08, 2);
                } else {
                    $unitSold = $product->unit_type;
                    $rawStockDeduction = $qty;
                    $unitCostSnapshot = (float) $product->supplier_cost_price;
                    $minSafePrice = round((float) $product->minimum_safe_price, 2);
                }

                if ($product->stock_quantity < $rawStockDeduction) {
                    throw new Exception("Insufficient stock for {$product->name}. Needed: {$rawStockDeduction} {$product->unit_type}, Available: {$product->stock_quantity} {$product->unit_type}.");
                }

                if ($negotiatedPrice < $minSafePrice) {
                    throw new Exception("Margin Guardrail Triggered: {$product->name} ({$unitSold}) cannot be sold below RM ".number_format($minSafePrice, 2).' (Cost + 8%).');
                }

                $lineSubtotal = round($negotiatedPrice * $qty, 2);
                $sstRate = ($product->sst_type === 'SALES_TAX' && (float) $product->sst_rate > 0)
                    ? round((float) $product->sst_rate, 2)
                    : 0.00;
                $lineTax = $sstRate > 0 ? round($lineSubtotal * ($sstRate / 100), 2) : 0.00;

                $subtotal += $lineSubtotal;
                $taxAmount += $lineTax;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_sold' => $unitSold,
                    'recorded_cost_price' => $unitCostSnapshot,
                    'lhdn_class_code' => $product->lhdn_class_code ?: '022',
                    'sst_rate' => $sstRate,
                    'tax_amount' => $lineTax,
                    'unit_price' => $negotiatedPrice,
                    'subtotal' => $lineSubtotal,
                ]);

                $product->decrement('stock_quantity', $rawStockDeduction);
            }

            $pointsRedeemed = 0;
            $discountAmount = 0.00;

            if ($requestedRedeemPoints > 0) {
                if (! $customer || $customer->isDefaultWalkIn()) {
                    throw new InvalidArgumentException('Loyalty point redemption requires a registered customer account.');
                }

                $redemption = $this->loyaltyService->calculateRedemption(
                    $requestedRedeemPoints,
                    (int) $customer->loyalty_points,
                    round($subtotal, 2)
                );

                $pointsRedeemed = $redemption['points_redeemed'];
                $discountAmount = $redemption['discount_amount'];

                if ($pointsRedeemed > 0) {
                    $customer->decrement('loyalty_points', $pointsRedeemed);
                }
            }

            $subtotal = round($subtotal, 2);
            $taxAmount = round($taxAmount, 2);
            $totalAmount = round(max(0, $subtotal - $discountAmount) + $taxAmount, 2);
            $pointsEarned = 0;

            if ($paymentStatus === 'CREDIT_HUTANG') {
                $projectedDebt = $customer->current_debt + $totalAmount;
                if ($projectedDebt > $customer->credit_limit) {
                    throw new Exception('HUTANG GATEKEEPER BLOCKED: Order total (RM '.number_format($totalAmount, 2).") pushes {$customer->name}'s debt to RM ".number_format($projectedDebt, 2).', exceeding their RM '.number_format((float) $customer->credit_limit, 2).' credit limit!');
                }
                $customer->increment('current_debt', $totalAmount);
            } elseif ($customer) {
                $pointsEarned = $this->loyaltyService->calculateEarnedPoints($subtotal);
                if ($pointsEarned > 0) {
                    $customer->increment('loyalty_points', $pointsEarned);
                }
            }

            $order->update([
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'points_earned' => $pointsEarned,
                'points_redeemed' => $pointsRedeemed,
            ]);

            $order->load(['customer', 'items.product']);

            $autoTrigger = $customer
                && $customer->isTaxReady()
                && ($customer->customer_type === 'CONTRACTOR' || $totalAmount >= (float) $supplier->einvoice_auto_threshold);

            $shouldSubmitEinvoice = $invoiceType === 'LHDN_EINVOICE' || $autoTrigger;

            if ($saveAsDraft) {
                $order->update([
                    'invoice_type' => $shouldSubmitEinvoice ? 'LHDN_EINVOICE' : $invoiceType,
                    'lhdn_status' => 'DRAFT',
                    'claim_token' => $shouldSubmitEinvoice ? null : bin2hex(random_bytes(32)),
                ]);

                return $order->fresh(['customer', 'user', 'items.product']);
            }

            if ($shouldSubmitEinvoice) {
                $submission = $this->myInvois->submitDocument($order, $supplier);
                $order->update([
                    'invoice_type' => 'LHDN_EINVOICE',
                    'lhdn_status' => $submission['status'],
                    'lhdn_uuid' => $submission['uuid'],
                    'lhdn_uin' => $submission['uuid'],
                    'lhdn_long_id' => $submission['long_id'],
                    'lhdn_validated_at' => $submission['validated_at'],
                    'lhdn_errors' => $submission['errors'] !== [] ? $submission['errors'] : null,
                ]);
            } else {
                $order->update([
                    'invoice_type' => 'STANDARD_RECEIPT',
                    'lhdn_status' => 'PENDING_CONSOLIDATION',
                    'claim_token' => bin2hex(random_bytes(32)),
                ]);
            }

            return $order->fresh(['customer', 'user', 'items.product']);
        });
    }
}
