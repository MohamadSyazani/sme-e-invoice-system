<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\AiOrderParserService;
use App\Services\CheckoutService;
use App\Services\TelegramDispatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class PosController extends Controller
{
    public function __construct(
        private readonly AiOrderParserService $aiOrderParser,
        private readonly TelegramDispatchService $telegramDispatcher,
        private readonly CheckoutService $checkoutService,
    ) {}

    public function index()
    {
        $products = Product::where('status', 'ACTIVE')->get();
        $products->each->append('display_image_url');
        $customers = Customer::where('status', 'ACTIVE')->orderBy('name', 'asc')->get();

        $posCustomerDirectory = $customers
            ->reject(fn (Customer $customer): bool => $customer->isDefaultWalkIn())
            ->values()
            ->map(fn (Customer $customer): array => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => (string) $customer->phone,
                'customer_type' => (string) $customer->customer_type,
                'trade_code' => (string) ($customer->trade_code ?? ''),
                'credit_limit' => (float) $customer->credit_limit,
                'current_debt' => (float) $customer->current_debt,
                'available_credit' => max(0.0, round((float) $customer->credit_limit - (float) $customer->current_debt, 2)),
                'loyalty_points' => (int) $customer->loyalty_points,
                'is_tax_ready' => $customer->isTaxReady(),
                'lhdn_tin' => (string) ($customer->lhdn_tin ?? ''),
            ])
            ->all();

        return view('pos.index', compact('products', 'customers', 'posCustomerDirectory'));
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
        $customTelegramChatId = trim((string) ($validated['telegram_chat_id'] ?? ''));

        try {
            $order = $this->checkoutService->process($validated, $cart, (int) Auth::id());

            if ($order->lhdn_status === 'DRAFT') {
                return redirect()
                    ->route('invoice.show', $order->id)
                    ->with('success', 'Draft E-Invoice saved. Review details and submit when ready.');
            }

            if ($order->lhdn_status === 'INVALID') {
                return redirect()
                    ->route('invoice.show', $order->id)
                    ->with('error', 'MyInvois validation rejected this e-Invoice. Telegram dispatch was skipped — review errors and resubmit.');
            }

            $targetChatId = $customTelegramChatId
                ?: ($order->customer && ! empty($order->customer->telegram_chat_id)
                    ? $order->customer->telegram_chat_id
                    : trim((string) config('services.telegram.default_chat_id', '')));

            $tgSent = $this->telegramDispatcher->dispatchInvoice($order, $order->customer, $targetChatId);

            $successMsg = $tgSent
                ? "Order processed and PDF E-Invoice dispatched to Telegram (Chat ID: {$targetChatId})!"
                : 'Order processed successfully!';

            return redirect()->route('invoice.show', $order->id)->with('success', $successMsg);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['redeem_points' => $e->getMessage()])->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function sendTelegram(Request $request, $id)
    {
        $validated = $request->validate([
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
        ]);

        $order = Order::with(['customer', 'user', 'items.product'])->findOrFail($id);

        if (in_array($order->lhdn_status, ['DRAFT', 'INVALID'], true)) {
            return back()->with('error', 'Cannot send Telegram PDF for a DRAFT or INVALID e-Invoice. Validate and resubmit first.');
        }

        $inputChatId = trim((string) ($validated['telegram_chat_id'] ?? ''));
        $chatId = $inputChatId
            ?: ($order->customer && ! empty($order->customer->telegram_chat_id)
                ? $order->customer->telegram_chat_id
                : trim((string) config('services.telegram.default_chat_id', '')));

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
