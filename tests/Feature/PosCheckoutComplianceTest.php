<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosCheckoutComplianceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_checkout_persists_item_tax_fields_claim_token_and_enforces_floor_and_hutang(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        $contractor = Customer::create([
            'name' => 'Kejora Builders',
            'phone' => '012-3331111',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 100.00,
            'current_debt' => 50.00,
            'loyalty_points' => 0,
            'status' => 'ACTIVE',
        ]);

        $product = Product::create([
            'sku' => 'CMP-01',
            'name' => 'Nippon Paint 5L',
            'category' => 'Paint',
            'unit_type' => 'TIN',
            'lhdn_class_code' => '032',
            'sst_type' => 'SALES_TAX',
            'sst_rate' => 6.00,
            'supplier_cost_price' => 50.00,
            'retail_selling_price' => 80.00,
            'stock_quantity' => 20,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        // Margin floor guardrail: Cost 50 * 1.08 = 54.00; price 52.00 must be blocked
        $this->actingAs($cashier)
            ->from(route('pos'))
            ->post(route('pos.checkout'), [
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 1, 'price' => 52.00, 'sale_mode' => 'BASE'],
                ]),
            ])
            ->assertSessionHas('error');

        // Hutang limit guardrail: remaining credit = 50.00, order = 80 + 4.80 SST = 84.80
        $this->actingAs($cashier)
            ->from(route('pos'))
            ->post(route('pos.checkout'), [
                'customer_id' => $contractor->id,
                'payment_status' => 'CREDIT_HUTANG',
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 1, 'price' => 80.00, 'sale_mode' => 'BASE'],
                ]),
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);

        // Walk-in standard receipt generates 64-char claim_token and persists OrderItem tax metadata
        $this->actingAs($cashier)
            ->post(route('pos.checkout'), [
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 1, 'price' => 80.00, 'sale_mode' => 'BASE'],
                ]),
                'payment_status' => 'PAID',
                'payment_method' => 'CASH',
                'invoice_type' => 'STANDARD_RECEIPT',
            ])
            ->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('PENDING_CONSOLIDATION', $order->lhdn_status);
        $this->assertSame(64, strlen((string) $order->claim_token));

        $item = $order->items->firstOrFail();
        $this->assertSame('032', $item->lhdn_class_code);
        $this->assertSame('6.00', (string) $item->sst_rate);
        $this->assertSame('4.80', (string) $item->tax_amount);
    }

    public function test_save_as_draft_and_daily_issuance_report_exclude_cancelled_totals(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);
        $product = Product::create([
            'sku' => 'RPT-01',
            'name' => 'Steel Angle Bar',
            'category' => 'Steel',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '008',
            'sst_type' => 'SALES_TAX',
            'sst_rate' => 10.00,
            'supplier_cost_price' => 20.00,
            'retail_selling_price' => 30.00,
            'stock_quantity' => 50,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        // Draft order: RM 30 + RM 3 SST = RM 33.00
        $this->actingAs($cashier)
            ->post(route('pos.checkout'), [
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 1, 'price' => 30.00, 'sale_mode' => 'BASE'],
                ]),
                'save_as_draft' => '1',
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect();

        $draftOrder = Order::firstOrFail();
        $this->assertSame('DRAFT', $draftOrder->lhdn_status);

        // Cancelled order must be excluded from totalSales & totalSstCollected
        Order::create([
            'user_id' => $cashier->id,
            'subtotal' => 200.00,
            'discount_amount' => 0.00,
            'tax_amount' => 20.00,
            'total_amount' => 220.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'CANCELLED',
            'cancellation_reason' => 'Wrong invoice',
        ]);

        $reportResponse = $this->actingAs($cashier)
            ->get(route('orders.report'))
            ->assertOk();

        $reportResponse->assertViewHas('totalOrders', 2);
        $reportResponse->assertViewHas('totalSales', 33.00);
        $reportResponse->assertViewHas('totalSstCollected', 3.00);

        $csvResponse = $this->actingAs($cashier)
            ->get(route('orders.report', ['export' => 'csv']))
            ->assertOk();

        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('DRAFT', $csv);
        $this->assertStringContainsString('CANCELLED', $csv);
    }

    public function test_pos_renders_unified_smart_ai_and_anonymous_walkin_buyer_flow(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        $contractor = Customer::create([
            'name' => 'Syarikat Seri Maju',
            'phone' => '019-5554321',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 5000.00,
            'current_debt' => 250.00,
            'loyalty_points' => 120,
            'status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($cashier)
            ->get(route('pos'))
            ->assertOk();

        $response->assertSee('Smart AI Order Parser')
            ->assertSee('5 beg simen, 2 paip PVC')
            ->assertSee('10 kotak skru, 2 tong cat putih')
            ->assertSee('Paste WhatsApp/walk-in order')
            ->assertDontSee('Baiki paip sinki bocor')
            ->assertDontSee('describe a repair job')
            ->assertDontSee('projectSummary')
            ->assertSee('Walk-In Sale (No ID Needed)')
            ->assertSee('+ Link Member / Contractor')
            ->assertSee('Need an e-Invoice? Walk-in buyers can scan the receipt QR later.')
            ->assertSee('memberSearchModal', false)
            ->assertSee('aiAssistantResultModal', false)
            ->assertSee('OK, Back to Cart')
            ->assertSee('Not sold in this store / currently out of stock', false)
            ->assertSee($contractor->trade_code)
            ->assertDontSee('id="ai_status_card"', false)
            ->assertDontSee('id="customer_select"', false);
    }
}
