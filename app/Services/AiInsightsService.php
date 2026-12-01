<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiInsightsService
{
    private const GROQ_ENDPOINT = 'https://api.groq.com/openai/v1/chat/completions';

    private const MODEL = 'openai/gpt-oss-20b';

    /**
     * Generate structured JSON inventory and contractor intelligence cards.
     *
     * @return array{status: string, http_status: int, cards?: array<int, array<string, string>>, generated_at?: string, message?: string}
     */
    public function generate(): array
    {
        $apiKey = trim((string) config('services.groq.api_key', ''));
        if ($apiKey === '') {
            return [
                'status' => 'error',
                'http_status' => 500,
                'message' => 'Missing Groq API Key',
            ];
        }

        try {
            $activeCatalog = Product::where('status', 'ACTIVE')
                ->get(['name', 'sku', 'stock_quantity', 'low_stock_threshold', 'unit_type', 'retail_selling_price']);

            $deadStock = Product::where('updated_at', '<', now()->subMonths(6))
                ->where('stock_quantity', '>', 0)
                ->get(['name', 'sku', 'stock_quantity', 'retail_selling_price']);

            $recentOrders = Order::with(['customer:id,name,customer_type', 'items.product:id,name,unit_type'])
                ->latest()
                ->take(12)
                ->get()
                ->map(function (Order $order): array {
                    return [
                        'customer' => $order->customer ? $order->customer->name : 'Walk-in',
                        'delivery_type' => $order->delivery_type,
                        'payment_status' => $order->payment_status,
                        'items' => $order->items->map(function ($item): string {
                            return ($item->product->name ?? 'Item').' ('.$item->quantity.' '.$item->unit_sold.')';
                        })->values(),
                    ];
                });

            $promptData = json_encode([
                'current_month' => now()->format('F Y'),
                'location' => 'Senawang, Negeri Sembilan, Malaysia',
                'active_inventory' => $activeCatalog,
                'dead_stock_inventory' => $deadStock,
                'recent_contractor_orders' => $recentOrders,
            ]);

            $systemPrompt = '
You are an elite B2B hardware store inventory & contractor analyst in Senawang, Negeri Sembilan, Malaysia.
Analyze the store\'s live inventory, recent contractor orders, and dead stock, then respond ONLY with a valid plain-text JSON object (no HTML, no markdown, no code blocks) matching this exact schema:
{
  "cards": [
    {
      "title": "Monsoon & Site Readiness",
      "badge": "Seasonal Protection",
      "summary": "Concise plain-text operational assessment referencing exact catalog items.",
      "action": "Specific storage or lorry delivery action to take this week."
    },
    {
      "title": "Contractor Next-Phase Forecast",
      "badge": "Order Velocity",
      "summary": "Concise plain-text forecast based on recent contractor orders.",
      "action": "Specific GRN restocking or follow-up action for low-stock SKUs."
    },
    {
      "title": "Capital & Bundle Strategy",
      "badge": "Margin & Turnover",
      "summary": "Concise plain-text dead-stock assessment using exact product names.",
      "action": "Practical contractor bundle pairing consumables (never more than 1 durable hand tool)."
    }
  ]
}

STRICT RULES:
- Return plain text strings ONLY (zero HTML tags like <strong>, <script>, or <ul>).
- Never mention generic weather trivia like temperature °C or humidity %. Focus 100% on hardware store operations.
';

            $verifySsl = (bool) config('services.http.verify_ssl', true);

            $response = Http::withOptions(['verify' => $verifySsl])
                ->timeout(45)
                ->connectTimeout(15)
                ->withToken($apiKey)
                ->withHeaders([
                    'User-Agent' => 'SME-Hardware-Hub/1.0',
                    'Accept' => 'application/json',
                ])
                ->post(self::GROQ_ENDPOINT, [
                    'model' => self::MODEL,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $promptData],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 2048,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                Log::error('Groq AI insights request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'status' => 'error',
                    'http_status' => 500,
                    'message' => 'Unable to generate AI insights right now.',
                ];
            }

            $rawContent = (string) $response->json('choices.0.message.content', '');
            $decoded = json_decode(trim($rawContent), true);

            if (! is_array($decoded) || ! isset($decoded['cards']) || ! is_array($decoded['cards'])) {
                Log::warning('Groq AI insights returned unexpected JSON shape', [
                    'content' => $rawContent,
                ]);

                return [
                    'status' => 'error',
                    'http_status' => 422,
                    'message' => 'AI insights returned an invalid response structure.',
                ];
            }

            $cards = collect($decoded['cards'])
                ->take(3)
                ->map(function ($card): array {
                    $item = is_array($card) ? $card : [];

                    return [
                        'title' => $this->sanitizePlainText($item['title'] ?? 'Inventory Insight'),
                        'badge' => $this->sanitizePlainText($item['badge'] ?? 'AI Insight'),
                        'summary' => $this->sanitizePlainText($item['summary'] ?? ''),
                        'action' => $this->sanitizePlainText($item['action'] ?? ''),
                    ];
                })
                ->values()
                ->all();

            return [
                'status' => 'success',
                'http_status' => 200,
                'generated_at' => now()->toIso8601String(),
                'cards' => $cards,
            ];
        } catch (Throwable $e) {
            Log::error('Groq AI insights exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'status' => 'error',
                'http_status' => 500,
                'message' => 'Unable to generate AI insights right now.',
            ];
        }
    }

    private function sanitizePlainText(mixed $value): string
    {
        return trim(strip_tags((string) $value));
    }
}
