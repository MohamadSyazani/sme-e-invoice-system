<?php

namespace Tests\Feature;

use App\Http\Middleware\OwnerAccess;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class OwnerAccessAndConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    private function createUser(string $name, string $username, string $role): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'password' => Hash::make('password123'),
            'role' => $role,
            'status' => 'ACTIVE',
        ]);
    }

    public function test_owner_access_returns_403_json_for_json_or_api_requests_and_redirects_web_requests(): void
    {
        $cashier = $this->createUser('Cashier One', 'cashier1', 'CASHIER');
        $owner = $this->createUser('Shop Owner', 'owner1', 'OWNER');

        $this->actingAs($cashier);
        $apiResponse = (new OwnerAccess)->handle(
            Request::create('/api/test', 'GET'),
            fn (): Response => response('ok')
        );
        $this->assertSame(403, $apiResponse->getStatusCode());
        $this->assertSame([
            'status' => 'error',
            'message' => 'Access Denied: Admin privileges required.',
        ], json_decode((string) $apiResponse->getContent(), true));

        $this->actingAs($owner)
            ->getJson('/api/ai-insights')
            ->assertNotFound();

        $this->actingAs($cashier)
            ->getJson('/products/create')
            ->assertStatus(403)
            ->assertExactJson([
                'status' => 'error',
                'message' => 'Access Denied: Admin privileges required.',
            ]);

        $this->actingAs($cashier)
            ->get('/products/create')
            ->assertRedirect(route('pos'))
            ->assertSessionHas('error', 'Access Denied: Admin privileges required.');

        $this->actingAs($owner)
            ->get('/products')
            ->assertOk();

        $this->actingAs($owner)
            ->get('/products/create')
            ->assertOk();
    }

    public function test_service_configs_are_wired_and_controllers_read_from_config(): void
    {
        $this->assertArrayHasKey('groq', config('services'));
        $this->assertArrayHasKey('api_key', config('services.groq'));
        $this->assertArrayHasKey('gemini', config('services'));
        $this->assertArrayHasKey('api_key', config('services.gemini'));
        $this->assertArrayHasKey('telegram', config('services'));
        $this->assertArrayHasKey('bot_token', config('services.telegram'));
        $this->assertArrayHasKey('default_chat_id', config('services.telegram'));
        $this->assertArrayHasKey('http', config('services'));
        $this->assertArrayHasKey('verify_ssl', config('services.http'));

        $owner = $this->createUser('Shop Owner', 'owner_cfg', 'OWNER');

        config(['services.groq.api_key' => '']);

        $this->actingAs($owner)
            ->postJson('/pos/parse-ai-order', ['raw_text' => '10 beg simen'])
            ->assertStatus(500)
            ->assertJson([
                'status' => 'error',
                'message' => 'Missing GROQ_API_KEY in .env',
            ]);

        config(['services.gemini.api_key' => '']);

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $fakeImage = UploadedFile::fake()->createWithContent('hardware.png', $pngBinary);

        $this->actingAs($owner)
            ->from('/products/create')
            ->post('/products/scan', ['hardware_image' => $fakeImage])
            ->assertRedirect('/products/create')
            ->assertSessionHas('error', 'System Error: Gemini API Key is missing.');
    }

    public function test_user_model_fillable_matches_users_schema(): void
    {
        $this->assertSame(
            ['name', 'username', 'password', 'role', 'status', 'must_change_password'],
            (new User)->getFillable()
        );

        $user = User::create([
            'name' => 'Ah Chong',
            'username' => 'ahchong_cashier',
            'password' => Hash::make('secret123'),
            'role' => 'CASHIER',
            'status' => 'ACTIVE',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Ah Chong',
            'username' => 'ahchong_cashier',
            'role' => 'CASHIER',
            'status' => 'ACTIVE',
        ]);
    }

    public function test_pdf_and_invoice_show_templates_fix_vert_lhdn_class_and_telegram_leak(): void
    {
        $owner = $this->createUser('Shop Owner', 'owner_tpl', 'OWNER');

        $customer = Customer::create([
            'name' => 'Binaan Maju',
            'phone' => '012-3456789',
            'email' => 'billing@binaan.my',
            'telegram_chat_id' => 'CUST_CHAT_123',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 5000,
            'current_debt' => 0,
            'loyalty_points' => 0,
        ]);

        $productWithClass = Product::create([
            'sku' => 'HW-045',
            'name' => 'Steel Bar Y12',
            'category' => 'Steel',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '045',
            'supplier_cost_price' => 20.00,
            'retail_selling_price' => 28.00,
            'stock_quantity' => 50,
            'low_stock_threshold' => 10,
            'status' => 'ACTIVE',
        ]);

        $productNullClass = Product::create([
            'sku' => 'HW-NULL',
            'name' => 'Cement 50kg',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'lhdn_class_code' => null,
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 20.00,
            'stock_quantity' => 5,
            'low_stock_threshold' => 10,
            'status' => 'ACTIVE',
        ]);

        $customerOrder = Order::create([
            'user_id' => $owner->id,
            'customer_id' => $customer->id,
            'total_amount' => 48.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
        ]);

        OrderItem::create([
            'order_id' => $customerOrder->id,
            'product_id' => $productWithClass->id,
            'quantity' => 1,
            'unit_sold' => 'PIECE',
            'recorded_cost_price' => 20.00,
            'unit_price' => 28.00,
            'subtotal' => 28.00,
        ]);

        OrderItem::create([
            'order_id' => $customerOrder->id,
            'product_id' => $productNullClass->id,
            'quantity' => 1,
            'unit_sold' => 'BAG',
            'recorded_cost_price' => 15.00,
            'unit_price' => 20.00,
            'subtotal' => 20.00,
        ]);

        $customerOrder->load(['customer', 'user', 'items.product']);

        $pdfHtml = view('invoices.pdf', ['order' => $customerOrder])->render();
        $this->assertStringContainsString('012-3456789 | billing@binaan.my', $pdfHtml);
        $this->assertStringNotContainsString('\vert{}', $pdfHtml);
        $this->assertStringContainsString('LHDN Class: 045', $pdfHtml);
        $this->assertStringContainsString('LHDN Class: 022', $pdfHtml);

        config(['services.telegram.default_chat_id' => 'SECRET_STORE_CHAT_999']);

        $walkInOrder = Order::create([
            'user_id' => $owner->id,
            'customer_id' => null,
            'total_amount' => 28.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
        ]);

        $this->actingAs($owner)
            ->get(route('invoice.show', $walkInOrder->id))
            ->assertOk()
            ->assertDontSee('SECRET_STORE_CHAT_999')
            ->assertDontSee('required>', false);

        $this->actingAs($owner)
            ->get(route('invoice.show', $customerOrder->id))
            ->assertOk()
            ->assertSee('value="CUST_CHAT_123"', false)
            ->assertDontSee('SECRET_STORE_CHAT_999');
    }

    public function test_dashboard_customers_and_pos_templates_fix_ui_and_bulk_cap_bugs(): void
    {
        $owner = $this->createUser('Shop Owner', 'owner_ui', 'OWNER');

        Product::create([
            'sku' => 'CEM-01',
            'name' => 'YTL Cement',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'bulk_unit_type' => 'PALLET',
            'bulk_conversion_rate' => 40,
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 20.00,
            'bulk_selling_price' => 760.00,
            'stock_quantity' => 5,
            'low_stock_threshold' => 10,
            'status' => 'ACTIVE',
        ]);

        $dashboardHtml = $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Low-Stock SKUs', $dashboardHtml);
        $this->assertStringContainsString('ESG Impact', $dashboardHtml);
        $this->assertStringNotContainsString('btn-generate-ai', $dashboardHtml);
        $this->assertStringNotContainsString('ai-mini-card', $dashboardHtml);
        $this->assertStringNotContainsString('/api/ai-insights', $dashboardHtml);

        $this->actingAs($owner)
            ->get(route('products.report'))
            ->assertOk()
            ->assertSee('5 BAG')
            ->assertSee('10 BAG');

        $customersHtml = $this->actingAs($owner)
            ->get(route('customers.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<input[^>]*name="email"[^>]*>.*?<\/div>\s*<\/div>\s*<div class="mb-3">\s*<label[^>]*>.*?Telegram Chat ID/s',
            $customersHtml
        );

        $this->actingAs($owner)
            ->get(route('pos'))
            ->assertOk()
            ->assertSee('getConversionRate', false)
            ->assertSee('getMaxAvailableQty', false);
    }
}
