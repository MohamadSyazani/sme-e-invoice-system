<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\AiOrderParserService;
use App\Services\TelegramDispatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    public function __construct(
        private readonly AiOrderParserService $aiOrderParser,
        private readonly TelegramDispatchService $telegramDispatcher,
    ) {}

    public function index()
    {
        $products = Product::where('status', 'ACTIVE')->get();
        $customers = Customer::orderBy('name', 'asc')->get();

        return view('pos.index', compact('products', 'customers'));
    }

    public function parseAiOrder(Request $request)
    {
        $validated = $request->validate([
            'raw_text' => 'required|string|max:2000',
        ]);

        $result = $this->aiOrderParser->parse((string) $validated['raw_text']);
        $httpStatus = $result['http_status'] ?? 200;
        unset($result['http_status']);

        return response()->json($result, $httpStatus);
    }

    public function checkout(CheckoutRequest $request)
    {
        $validated = $request->validated();
        $cart = $request->validatedCartItems();
        $customerId = $validated['customer_id'] ?? null;
        $paymentStatus = $validated['payment_status'];
        $paymentMethod = $validated['payment_method'];
        $deliveryType = $validated['delivery_type'];
        $deliveryAddress = isset($validated['delivery_address']) ? trim((string) $validated['delivery_address']) : null;
        $invoiceType = $validated['invoice_type'];
        $rawAiPrompt = $validated['raw_ai_prompt'] ?? null;
        $customTelegramChatId = trim((string) ($validated['telegram_chat_id'] ?? ''));

        if ($deliveryType === 'SITE_DELIVERY' && empty($deliveryAddress)) {
            return back()->with('error', 'Site Delivery requires a valid construction site address for the Lorry DO.');
        }

        DB::beginTransaction();
        try {
            $totalAmount = 0;
            $customer = null;

            if (! empty($customerId)) {
                $customer = Customer::lockForUpdate()->findOrFail($customerId);
                if ($customTelegramChatId !== '' && $customer->telegram_chat_id !== $customTelegramChatId) {
                    $customer->telegram_chat_id = $customTelegramChatId;
                    $customer->save();
                }
            }

            if ($paymentStatus === 'CREDIT_HUTANG' && ! $customer) {
                throw new \Exception('Credit (Hutang) checkout requires selecting a registered Contractor account.');
            }

            $lhdnStatus = $invoiceType === 'LHDN_EINVOICE' ? 'VALIDATED' : 'PENDING_CONSOLIDATION';
            $lhdnUin = $invoiceType === 'LHDN_EINVOICE' ? 'UIN-MY-'.strtoupper(uniqid()) : null;

            $order = Order::create([
                'user_id' => Auth::id(),
                'customer_id' => $customer ? $customer->id : null,
                'total_amount' => 0,
                'payment_method' => $paymentStatus === 'CREDIT_HUTANG' ? 'CREDIT_TERM' : $paymentMethod,
                'payment_status' => $paymentStatus,
                'delivery_type' => $deliveryType,
                'delivery_address' => $deliveryType === 'SITE_DELIVERY' ? $deliveryAddress : null,
                'invoice_type' => $invoiceType,
                'lhdn_status' => $lhdnStatus,
                'lhdn_uin' => $lhdnUin,
                'raw_ai_prompt' => $rawAiPrompt,
            ]);

            foreach ($cart as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['id']);
                $saleMode = $item['sale_mode'];
                $qty = $item['qty'];
                $negotiatedPrice = $item['price'];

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
                    $minSafePrice = (float) $product->minimum_safe_price;
                }

                if ($product->stock_quantity < $rawStockDeduction) {
                    throw new \Exception("Insufficient stock for {$product->name}. Needed: {$rawStockDeduction} {$product->unit_type}, Available: {$product->stock_quantity} {$product->unit_type}.");
                }

                if ($negotiatedPrice < $minSafePrice) {
                    throw new \Exception("Margin Guardrail Triggered: {$product->name} ({$unitSold}) cannot be sold below RM ".number_format($minSafePrice, 2).' (Cost + 8%).');
                }

                $subtotal = round($negotiatedPrice * $qty, 2);
                $totalAmount += $subtotal;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_sold' => $unitSold,
                    'recorded_cost_price' => $unitCostSnapshot,
                    'unit_price' => $negotiatedPrice,
                    'subtotal' => $subtotal,
                ]);

                $product->decrement('stock_quantity', $rawStockDeduction);
            }

            if ($paymentStatus === 'CREDIT_HUTANG') {
                $projectedDebt = $customer->current_debt + $totalAmount;
                if ($projectedDebt > $customer->credit_limit) {
                    throw new \Exception('HUTANG GATEKEEPER BLOCKED: Order total (RM '.number_format($totalAmount, 2).") pushes {$customer->name}'s debt to RM ".number_format($projectedDebt, 2).', exceeding their RM '.number_format($customer->credit_limit, 2).' credit limit!');
                }
                $customer->increment('current_debt', $totalAmount);
            } elseif ($customer) {
                $pointsEarned = floor($totalAmount / 10);
                $customer->increment('loyalty_points', $pointsEarned);
            }

            $order->update(['total_amount' => $totalAmount]);

            DB::commit();

            $targetChatId = $customTelegramChatId
                ?: ($customer && ! empty($customer->telegram_chat_id) ? $customer->telegram_chat_id : trim((string) config('services.telegram.default_chat_id', '')));

            $order->load(['customer', 'user', 'items.product']);
            $tgSent = $this->telegramDispatcher->dispatchInvoice($order, $customer, $targetChatId);

            $successMsg = $tgSent
                ? "Order processed and PDF E-Invoice dispatched to Telegram (Chat ID: {$targetChatId})!"
                : 'Order processed successfully!';

            return redirect()->route('invoice.show', $order->id)->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', $e->getMessage());
        }
    }

    public function sendTelegram(Request $request, $id)
    {
        $validated = $request->validate([
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
        ]);

        $order = Order::with(['customer', 'user', 'items.product'])->findOrFail($id);
        $inputChatId = trim((string) ($validated['telegram_chat_id'] ?? ''));
        $chatId = $inputChatId
            ?: ($order->customer && ! empty($order->customer->telegram_chat_id) ? $order->customer->telegram_chat_id : trim((string) config('services.telegram.default_chat_id', '')));

        if ($chatId === '') {
            return back()->with('error', 'Please enter a valid Customer Telegram Chat ID.');
        }

        if ($order->customer && $inputChatId !== '' && $order->customer->telegram_chat_id !== $inputChatId) {
            $order->customer->update(['telegram_chat_id' => $inputChatId]);
        }

        $sent = $this->telegramDispatcher->dispatchInvoice($order, $order->customer, $chatId);

        if ($sent) {
            return back()->with('success', "PDF E-Invoice sent to customer's Telegram (Chat ID: {$chatId})!");
        }

        return back()->with('error', 'Failed to send Telegram PDF E-Invoice. Check your TELEGRAM_BOT_TOKEN and ensure the customer has started the bot.');
    }
}
