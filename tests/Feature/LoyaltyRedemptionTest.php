<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyRedemptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_checkout_calculates_product_sst_and_awards_loyalty_points(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        $customer = Customer::create([
            'name' => 'Syarikat Jaya',
            'phone' => '012-7776655',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 5000.00,
            'current_debt' => 0.00,
            'loyalty_points' => 25,
            'status' => 'ACTIVE',
        ]);

        // Product with 10% SALES_TAX: 2 * RM 50.00 = RM 100.00 subtotal, RM 10.00 SST
        $taxableProduct = Product::create([
            'sku' => 'SST-01',
            'name' => 'Power Drill 18V',
            'category' => 'Tools',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '031',
            'sst_type' => 'SALES_TAX',
            'sst_rate' => 10.00,
            'supplier_cost_price' => 30.00,
            'retail_selling_price' => 50.00,
            'stock_quantity' => 20,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        // Product with NONE SST: 1 * RM 25.00 = RM 25.00 subtotal, RM 0.00 SST
        $nonTaxableProduct = Product::create([
            'sku' => 'NON-01',
            'name' => 'Cement 50kg',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'lhdn_class_code' => '008',
            'sst_type' => 'NONE',
            'sst_rate' => 0.00,
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 25.00,
            'stock_quantity' => 30,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        // Total subtotal = 125.00 -> 12 points earned; SST = 10.00; Grand total = 135.00
        $this->actingAs($cashier)
            ->post(route('pos.checkout'), [
                'customer_id' => $customer->id,
                'cart_data' => json_encode([
                    ['id' => $taxableProduct->id, 'qty' => 2, 'price' => 50.00, 'sale_mode' => 'BASE'],
                    ['id' => $nonTaxableProduct->id, 'qty' => 1, 'price' => 25.00, 'sale_mode' => 'BASE'],
                ]),
                'payment_status' => 'PAID',
                'payment_method' => 'CASH',
                'delivery_type' => 'COUNTER_PICKUP',
                'invoice_type' => 'STANDARD_RECEIPT',
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('125.00', (string) $order->subtotal);
        $this->assertSame('0.00', (string) $order->discount_amount);
        $this->assertSame('10.00', (string) $order->tax_amount);
        $this->assertSame('135.00', (string) $order->total_amount);
        $this->assertSame(12, $order->points_earned);
        $this->assertSame(0, $order->points_redeemed);

        // 25 existing + 12 earned = 37 points
        $this->assertSame(37, $customer->fresh()->loyalty_points);
    }

    public function test_checkout_redeems_loyalty_points_and_reduces_grand_total(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        $customer = Customer::create([
            'name' => 'Loyal Contractor',
            'phone' => '012-4445566',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 5000.00,
            'current_debt' => 0.00,
            'loyalty_points' => 250,
            'status' => 'ACTIVE',
        ]);

        $product = Product::create([
            'sku' => 'LOY-01',
            'name' => 'Safety Helmet',
            'category' => 'Safety',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '022',
            'sst_type' => 'SALES_TAX',
            'sst_rate' => 10.00,
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 25.00,
            'stock_quantity' => 20,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        // 4 * RM 25 = RM 100 subtotal; redeem 100 pts = -RM 10.00; SST = RM 10.00; total = 100 - 10 + 10 = RM 100.00
        // Earned on subtotal RM 100 = 10 pts -> new balance = 250 - 100 + 10 = 160 pts
        $this->actingAs($cashier)
            ->post(route('pos.checkout'), [
                'customer_id' => $customer->id,
                'redeem_points' => 100,
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 4, 'price' => 25.00, 'sale_mode' => 'BASE'],
                ]),
                'payment_status' => 'PAID',
                'payment_method' => 'DUITNOW_QR',
                'delivery_type' => 'COUNTER_PICKUP',
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('100.00', (string) $order->subtotal);
        $this->assertSame('10.00', (string) $order->discount_amount);
        $this->assertSame('10.00', (string) $order->tax_amount);
        $this->assertSame('100.00', (string) $order->total_amount);
        $this->assertSame(100, $order->points_redeemed);
        $this->assertSame(10, $order->points_earned);
        $this->assertSame(160, $customer->fresh()->loyalty_points);
    }

    public function test_checkout_rejects_invalid_loyalty_redemptions(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        $customer = Customer::create([
            'name' => 'Limited Points Buyer',
            'phone' => '012-1110000',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 5000.00,
            'current_debt' => 0.00,
            'loyalty_points' => 150,
            'status' => 'ACTIVE',
        ]);

        $product = Product::create([
            'sku' => 'LOY-02',
            'name' => 'Steel Wire Roll',
            'category' => 'Wire',
            'unit_type' => 'ROLL',
            'lhdn_class_code' => '022',
            'sst_type' => 'NONE',
            'sst_rate' => 0.00,
            'supplier_cost_price' => 20.00,
            'retail_selling_price' => 30.00,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
            'status' => 'ACTIVE',
        ]);

        $cart = json_encode([
            ['id' => $product->id, 'qty' => 2, 'price' => 30.00, 'sale_mode' => 'BASE'],
        ]);

        // Non-multiple of 100
        $this->actingAs($cashier)
            ->from(route('pos'))
            ->post(route('pos.checkout'), [
                'customer_id' => $customer->id,
                'redeem_points' => 150,
                'cart_data' => $cart,
            ])
            ->assertRedirect(route('pos'))
            ->assertSessionHasErrors('redeem_points');

        // Exceeds available balance (200 > 150)
        $this->actingAs($cashier)
            ->from(route('pos'))
            ->post(route('pos.checkout'), [
                'customer_id' => $customer->id,
                'redeem_points' => 200,
                'cart_data' => $cart,
            ])
            ->assertRedirect(route('pos'))
            ->assertSessionHasErrors('redeem_points');

        // Walk-in customer attempting redemption
        $this->actingAs($cashier)
            ->from(route('pos'))
            ->post(route('pos.checkout'), [
                'customer_id' => null,
                'redeem_points' => 100,
                'cart_data' => $cart,
            ])
            ->assertRedirect(route('pos'))
            ->assertSessionHasErrors('redeem_points');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(150, $customer->fresh()->loyalty_points);
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }
}
