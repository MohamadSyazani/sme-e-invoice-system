<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\TelegramDispatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AuthAndSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_active_user_can_login_and_audit_log_is_recorded_while_inactive_user_is_blocked(): void
    {
        $activeUser = User::factory()->create([
            'username' => 'active_cashier',
            'password' => Hash::make('secret123'),
            'role' => 'CASHIER',
            'status' => 'ACTIVE',
        ]);

        $inactiveUser = User::factory()->inactive()->create([
            'username' => 'inactive_cashier',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'username' => 'inactive_cashier',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseMissing('user_login_logs', ['user_id' => $inactiveUser->id]);

        $this->post('/login', [
            'username' => 'active_cashier',
            'password' => 'secret123',
        ])->assertRedirect(route('pos'));

        $this->assertAuthenticatedAs($activeUser);
        $this->assertDatabaseHas('user_login_logs', ['user_id' => $activeUser->id]);
    }

    public function test_login_route_enforces_throttle_rate_limit(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post('/login', [
                'username' => 'nonexistent_user',
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'username' => 'nonexistent_user',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_checkout_request_rejects_malformed_cart_data_and_invalid_enums(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);
        $product = Product::create([
            'sku' => 'HW-CHK-01',
            'name' => 'Portland Cement',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 20.00,
            'stock_quantity' => 50,
            'low_stock_threshold' => 10,
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($cashier)
            ->from('/pos')
            ->post('/pos/checkout', [
                'cart_data' => '{not-valid-json',
            ])
            ->assertRedirect('/pos')
            ->assertSessionHasErrors('cart_items');

        $this->actingAs($cashier)
            ->from('/pos')
            ->post('/pos/checkout', [
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 0, 'price' => -5, 'mode' => 'INVALID_MODE'],
                ]),
                'payment_status' => 'INVALID_STATUS',
                'payment_method' => 'CRYPTO',
                'delivery_type' => 'SITE_DELIVERY',
                'delivery_address' => '',
                'invoice_type' => 'UNKNOWN_TYPE',
            ])
            ->assertRedirect('/pos')
            ->assertSessionHasErrors([
                'cart_items.0.qty',
                'cart_items.0.price',
                'cart_items.0.mode',
                'payment_status',
                'payment_method',
                'delivery_address',
                'invoice_type',
            ]);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_ai_insights_returns_structured_json_and_strips_script_tags(): void
    {
        $owner = User::factory()->owner()->create();
        config(['services.groq.api_key' => 'test-groq-key', 'services.http.verify_ssl' => true]);

        Http::fake([
            'https://api.groq.com/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'cards' => [
                                    [
                                        'title' => 'Monsoon & Site Readiness<script>alert(1)</script>',
                                        'badge' => '<b>Seasonal</b>',
                                        'summary' => 'Keep cement pallets covered.<img src=x onerror=alert(1)>',
                                        'action' => 'Use tarpaulin for site deliveries.',
                                    ],
                                ],
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($owner)
            ->getJson('/api/ai-insights')
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'generated_at',
                'cards' => [
                    ['title', 'badge', 'summary', 'action'],
                ],
            ]);

        $payload = $response->json();
        $this->assertSame('success', $payload['status']);
        $this->assertSame('Monsoon & Site Readinessalert(1)', $payload['cards'][0]['title']);
        $this->assertStringNotContainsString('<script>', $payload['cards'][0]['title']);
        $this->assertStringNotContainsString('<img', $payload['cards'][0]['summary']);

        $dashboardHtml = $this->actingAs($owner)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringNotContainsString('container.innerHTML = data.insights', $dashboardHtml);
    }

    public function test_gemini_vision_scan_sanitizes_failures_without_leaking_model_lists(): void
    {
        $owner = User::factory()->owner()->create();
        config(['services.gemini.api_key' => 'test-gemini-key', 'services.http.verify_ssl' => true]);

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Internal quota debug secret string'],
            ], 500),
        ]);

        Log::spy();

        $this->actingAs($owner)
            ->from('/products/create')
            ->post('/products/scan', [
                'hardware_image' => UploadedFile::fake()->createWithContent('hammer.png', $pngBinary),
            ])
            ->assertRedirect('/products/create')
            ->assertSessionHas('error', 'Unable to scan the hardware image right now. Please try again or enter SKU details manually.');

        Http::assertSentCount(1);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_gemini_vision_scan_extracts_sanitized_sku_data_on_success(): void
    {
        $owner = User::factory()->owner()->create();
        config(['services.gemini.api_key' => 'test-gemini-key', 'services.http.verify_ssl' => true]);

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'name' => 'Claw Hammer',
                                        'category' => 'Hand Tools',
                                        'sku' => 'HW-101',
                                        'unit_type' => 'PIECE',
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->from('/products/create')
            ->post('/products/scan', [
                'hardware_image' => UploadedFile::fake()->createWithContent('hammer2.png', $pngBinary),
            ])
            ->assertRedirect('/products/create')
            ->assertSessionHas('success', 'Image scanned successfully!')
            ->assertSessionHas('ai_data', [
                'name' => 'Claw Hammer',
                'category' => 'Hand Tools',
                'sku' => 'HW-101',
                'unit_type' => 'PIECE',
            ]);
    }

    public function test_telegram_dispatch_service_logs_failures_and_cleans_up_temp_files(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::create([
            'sku' => 'HW-TG-01',
            'name' => 'PVC Pipe 20mm',
            'category' => 'Plumbing',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 5.00,
            'retail_selling_price' => 8.00,
            'stock_quantity' => 20,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        $order = Order::create([
            'user_id' => $owner->id,
            'customer_id' => null,
            'total_amount' => 16.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_sold' => 'PIECE',
            'recorded_cost_price' => 5.00,
            'unit_price' => 8.00,
            'subtotal' => 16.00,
        ]);

        $order->load(['customer', 'user', 'items.product']);

        config(['services.telegram.bot_token' => 'test-tg-token', 'services.http.verify_ssl' => true]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Bad Request'], 400),
        ]);

        Log::spy();

        $beforeCount = count(glob(sys_get_temp_dir().DIRECTORY_SEPARATOR.'einvoice_*') ?: []);
        $sent = app(TelegramDispatchService::class)->dispatchInvoice($order, null, '123456789');
        $afterCount = count(glob(sys_get_temp_dir().DIRECTORY_SEPARATOR.'einvoice_*') ?: []);

        $this->assertFalse($sent);
        $this->assertSame($beforeCount, $afterCount);
        Log::shouldHaveReceived('error')->once();
    }
}
