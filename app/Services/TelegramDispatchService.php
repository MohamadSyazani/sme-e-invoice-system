<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramDispatchService
{
    /**
     * Render a PDF e-invoice to a unique temporary path and dispatch it via Telegram.
     */
    public function dispatchInvoice(Order $order, ?Customer $customer, string $targetChatId): bool
    {
        $telegramToken = trim((string) config('services.telegram.bot_token', ''));
        if ($telegramToken === '' || trim($targetChatId) === '') {
            return false;
        }

        $invoiceNo = str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
        $customerName = $customer ? $customer->name : 'Walk-in Customer';
        $paymentLabel = $order->payment_status === 'CREDIT_HUTANG'
            ? 'CREDIT (HUTANG)'
            : 'PAID ('.$order->payment_method.')';

        $caption = "🧾 SME Hardware Hub - Official PDF E-Invoice\n"
            ."━━━━━━━━━━━━━━━━━━━━\n"
            ."📌 Invoice: #{$invoiceNo}\n"
            ."👤 Customer: {$customerName}\n"
            ."💳 Status: {$paymentLabel}\n"
            ."🚚 Fulfillment: {$order->delivery_type}\n"
            .'💰 Grand Total: RM '.number_format((float) $order->total_amount, 2)."\n\n"
            .'📄 Please find your official PDF E-Invoice attached.';

        $tempFilePath = tempnam(sys_get_temp_dir(), 'einvoice_');
        if ($tempFilePath === false) {
            Log::error('Failed to allocate temporary PDF file for Telegram dispatch', [
                'order_id' => $order->id,
            ]);

            return false;
        }

        try {
            $pdf = Pdf::loadView('invoices.pdf', compact('order'))->setPaper('a4', 'portrait');
            file_put_contents($tempFilePath, $pdf->output());

            $fileName = "E-Invoice_{$invoiceNo}.pdf";
            $endpoint = 'https://api.telegram.org/bot'.$telegramToken.'/sendDocument';
            $verifySsl = (bool) config('services.http.verify_ssl', true);

            $response = Http::withOptions(['verify' => $verifySsl])
                ->timeout(30)
                ->connectTimeout(10)
                ->attach('document', (string) file_get_contents($tempFilePath), $fileName)
                ->post($endpoint, [
                    'chat_id' => $targetChatId,
                    'caption' => $caption,
                ]);

            if (! $response->successful()) {
                Log::error('Telegram PDF dispatch failed', [
                    'order_id' => $order->id,
                    'chat_id' => $targetChatId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::error('Telegram PDF dispatch exception', [
                'order_id' => $order->id,
                'chat_id' => $targetChatId,
                'message' => $e->getMessage(),
            ]);

            return false;
        } finally {
            if (is_file($tempFilePath)) {
                @unlink($tempFilePath);
            }
        }
    }
}
