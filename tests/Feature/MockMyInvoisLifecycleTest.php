<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MockMyInvoisLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedTaxReadyBuyer(): Customer
    {
        return Customer::create([
            'name' => 'Bina Jaya Sdn Bhd',
            'phone' => '012-5551234',
            'lhdn_tin' => 'C2584910200',
            'id_type' => 'BRN',
            'id_value' => '202401012345',
            'address_line' => '18 Jalan Perusahaan',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 10000.00,
            'current_debt' => 0.00,
            'loyalty_points' => 0,
            'status' => 'ACTIVE',
        ]);
    }

    private function seedProduct(): Product
    {
        return Product::create([
            'sku' => 'MYINV-01',
            'name' => 'YTL Cement 50kg',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'lhdn_class_code' => '008',
            'sst_type' => 'NONE',
            'sst_rate' => 0.00,
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 22.00,
            'stock_quantity' => 50,
            'low_stock_threshold' => 10,
            'status' => 'ACTIVE',
        ]);
    }

    public function test_valid_einvoice_submission_generates_uuid_long_id_and_timestamp(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);
        $buyer = $this->seedTaxReadyBuyer();
        $product = $this->seedProduct();

        $this->actingAs($cashier)
            ->post(route('pos.checkout'), [
                'customer_id' => $buyer->id,
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 2, 'price' => 22.00, 'sale_mode' => 'BASE'],
                ]),
                'payment_status' => 'PAID',
                'payment_method' => 'CASH',
                'delivery_type' => 'COUNTER_PICKUP',
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('LHDN_EINVOICE', $order->invoice_type);
        $this->assertSame('VALID', $order->lhdn_status);
        $this->assertTrue(Str::isUuid((string) $order->lhdn_uuid));
        $this->assertNotEmpty($order->lhdn_long_id);
        $this->assertNotNull($order->lhdn_validated_at);
        $this->assertNull($order->lhdn_errors);
    }

    public function test_simulated_validation_error_produces_invalid_and_resubmit_validates(): void
    {
        $owner = User::factory()->owner()->create();
        $buyer = $this->seedTaxReadyBuyer();
        $product = $this->seedProduct();

        $supplier = SupplierProfile::create([
            'company_name' => 'SME Hardware Hub Sdn Bhd',
            'lhdn_tin' => 'C2584910200',
            'brn_ssm' => '202401012345',
            'msic_code' => '47520',
            'business_activity' => 'Hardware retail',
            'address' => '18 Jalan Perusahaan',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'phone' => '06-6778899',
            'email' => 'tax@sme.my',
            'default_sst_rate' => 0.00,
            'einvoice_auto_threshold' => 100.00,
            'simulate_validation_error' => true,
            'simulated_error_code' => 'ERR_INVALID_BUYER_TIN',
        ]);

        $this->actingAs($owner)
            ->post(route('pos.checkout'), [
                'customer_id' => $buyer->id,
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 2, 'price' => 22.00, 'sale_mode' => 'BASE'],
                ]),
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('INVALID', $order->lhdn_status);
        $this->assertNull($order->lhdn_uuid);
        $this->assertIsArray($order->lhdn_errors);
        $this->assertSame('ERR_INVALID_BUYER_TIN', $order->lhdn_errors[0]['code']);

        // Disable simulator error toggle and resubmit
        $supplier->update([
            'simulate_validation_error' => false,
            'simulated_error_code' => null,
        ]);

        $this->actingAs($owner)
            ->postJson(route('invoice.resubmit', $order->id))
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'lhdn_status' => 'VALID',
            ]);

        $order->refresh();
        $this->assertSame('VALID', $order->lhdn_status);
        $this->assertTrue(Str::isUuid((string) $order->lhdn_uuid));
        $this->assertNull($order->lhdn_errors);
    }

    public function test_cancellation_succeeds_within_72_hours_and_is_blocked_after_72_hours(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);
        $buyer = $this->seedTaxReadyBuyer();
        $product = $this->seedProduct();

        // Checkout inside window
        $now = Carbon::parse('2026-11-20 10:00:00');
        Carbon::setTestNow($now);

        $this->actingAs($cashier)
            ->post(route('pos.checkout'), [
                'customer_id' => $buyer->id,
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 1, 'price' => 22.00, 'sale_mode' => 'BASE'],
                ]),
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect();

        $recentOrder = Order::firstOrFail();
        $this->assertTrue($recentOrder->canBeCancelled());

        // Cancel at +12 hours -> succeeds
        Carbon::setTestNow($now->copy()->addHours(12));
        $this->actingAs($cashier)
            ->postJson(route('invoice.cancel', $recentOrder->id), [
                'cancellation_reason' => 'Duplicate entry at POS counter',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'lhdn_status' => 'CANCELLED',
            ]);

        $recentOrder->refresh();
        $this->assertSame('CANCELLED', $recentOrder->lhdn_status);
        $this->assertSame('Duplicate entry at POS counter', $recentOrder->cancellation_reason);
        $this->assertNotNull($recentOrder->lhdn_cancelled_at);

        // Second valid invoice, then jump +73 hours -> strictly blocked
        Carbon::setTestNow($now);
        $this->actingAs($cashier)
            ->post(route('pos.checkout'), [
                'customer_id' => $buyer->id,
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 1, 'price' => 22.00, 'sale_mode' => 'BASE'],
                ]),
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect();

        $expiredOrder = Order::orderByDesc('id')->firstOrFail();
        Carbon::setTestNow($now->copy()->addHours(73));
        $this->assertFalse($expiredOrder->canBeCancelled());

        $this->actingAs($cashier)
            ->postJson(route('invoice.cancel', $expiredOrder->id), [
                'cancellation_reason' => 'Attempting late cancellation',
            ])
            ->assertStatus(422)
            ->assertJson([
                'status' => 'error',
            ]);

        $this->assertSame('VALID', $expiredOrder->fresh()->lhdn_status);
    }

    public function test_invalid_and_draft_invoices_skip_telegram_dispatch_on_checkout_and_manual_send(): void
    {
        $this->assertSame('', (string) config('services.telegram.bot_token'));
        $this->assertSame('', (string) config('services.telegram.default_chat_id'));

        config([
            'services.telegram.bot_token' => 'test-tg-token',
            'services.telegram.default_chat_id' => '999888777',
        ]);
        Http::fake();

        $owner = User::factory()->owner()->create();
        $buyer = $this->seedTaxReadyBuyer();
        $product = $this->seedProduct();

        SupplierProfile::create([
            'company_name' => 'SME Hardware Hub Sdn Bhd',
            'lhdn_tin' => 'C2584910200',
            'brn_ssm' => '202401012345',
            'msic_code' => '47520',
            'business_activity' => 'Hardware retail',
            'address' => '18 Jalan Perusahaan',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'phone' => '06-6778899',
            'email' => 'tax@sme.my',
            'default_sst_rate' => 0.00,
            'einvoice_auto_threshold' => 100.00,
            'simulate_validation_error' => true,
            'simulated_error_code' => 'ERR_INVALID_BUYER_TIN',
        ]);

        // INVALID e-Invoice checkout must skip Telegram dispatch
        $this->actingAs($owner)
            ->post(route('pos.checkout'), [
                'customer_id' => $buyer->id,
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 2, 'price' => 22.00, 'sale_mode' => 'BASE'],
                ]),
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $invalidOrder = Order::firstOrFail();
        $this->assertSame('INVALID', $invalidOrder->lhdn_status);
        $this->assertSame(0, (int) $invalidOrder->telegram_dispatch_count);
        Http::assertNothingSent();

        // Manual Telegram send on INVALID e-Invoice is also blocked
        $this->actingAs($owner)
            ->from(route('invoice.show', $invalidOrder->id))
            ->post(route('invoice.telegram', $invalidOrder->id), [
                'telegram_chat_id' => '123456789',
            ])
            ->assertRedirect(route('invoice.show', $invalidOrder->id))
            ->assertSessionHas('error');
        Http::assertNothingSent();

        // Manual Telegram send on DRAFT e-Invoice is also blocked
        $this->actingAs($owner)
            ->post(route('pos.checkout'), [
                'customer_id' => $buyer->id,
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 1, 'price' => 22.00, 'sale_mode' => 'BASE'],
                ]),
                'save_as_draft' => '1',
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect();

        $draftOrder = Order::orderByDesc('id')->firstOrFail();
        $this->assertSame('DRAFT', $draftOrder->lhdn_status);

        $this->actingAs($owner)
            ->from(route('invoice.show', $draftOrder->id))
            ->post(route('invoice.telegram', $draftOrder->id), [
                'telegram_chat_id' => '123456789',
            ])
            ->assertRedirect(route('invoice.show', $draftOrder->id))
            ->assertSessionHas('error');
        Http::assertNothingSent();
    }
}
