<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_cashier_is_blocked_from_supplier_profile_settings(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        $this->actingAs($cashier)
            ->get(route('settings.supplier.edit'))
            ->assertRedirect(route('pos'))
            ->assertSessionHas('error');

        $this->actingAs($cashier)
            ->getJson(route('settings.supplier.edit'))
            ->assertStatus(403);

        $this->actingAs($cashier)
            ->putJson(route('settings.supplier.update'), [])
            ->assertStatus(403);
    }

    public function test_owner_can_update_supplier_profile_and_simulator_validation_rules_apply(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get(route('settings.supplier.edit'))
            ->assertOk()
            ->assertSee('Supplier LHDN E-Invoice Config & Simulator', false);

        $this->actingAs($owner)
            ->from(route('settings.supplier.edit'))
            ->put(route('settings.supplier.update'), [
                'company_name' => 'Bina Jaya Hardware Sdn Bhd',
                'lhdn_tin' => 'bad',
                'brn_ssm' => '202401009999',
                'msic_code' => '475',
                'business_activity' => 'Hardware retail',
                'address' => '12 Jalan Industri',
                'postcode' => '70450',
                'city' => 'Seremban',
                'state_code' => '05',
                'phone' => '06-6001122',
                'email' => 'tax@binajaya.my',
                'default_sst_rate' => 6,
                'einvoice_auto_threshold' => 100,
                'simulate_validation_error' => '1',
                'simulated_error_code' => '',
            ])
            ->assertRedirect(route('settings.supplier.edit'))
            ->assertSessionHasErrors(['lhdn_tin', 'msic_code', 'simulated_error_code']);

        $this->actingAs($owner)
            ->from(route('settings.supplier.edit'))
            ->put(route('settings.supplier.update'), [
                'company_name' => 'Bina Jaya Hardware Sdn Bhd',
                'lhdn_tin' => 'c9988776655',
                'brn_ssm' => '202401009999',
                'sst_reg_no' => 'W10-2408-32000111',
                'msic_code' => '47520',
                'business_activity' => 'Retail sale of hardware, paints and glass',
                'address' => 'No. 12, Jalan Industri Senawang',
                'postcode' => '70450',
                'city' => 'Seremban',
                'state_code' => '05',
                'phone' => '06-6001122',
                'email' => 'tax@binajaya.my',
                'default_sst_rate' => 6.00,
                'einvoice_auto_threshold' => 150.00,
                'simulate_validation_error' => '1',
                'simulated_error_code' => 'ERR_INVALID_BUYER_TIN',
            ])
            ->assertRedirect(route('settings.supplier.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('supplier_profiles', [
            'company_name' => 'Bina Jaya Hardware Sdn Bhd',
            'lhdn_tin' => 'C9988776655',
            'brn_ssm' => '202401009999',
            'sst_reg_no' => 'W10-2408-32000111',
            'msic_code' => '47520',
            'simulate_validation_error' => 1,
            'simulated_error_code' => 'ERR_INVALID_BUYER_TIN',
        ]);
    }

    public function test_invoice_views_render_supplier_profile_dynamically(): void
    {
        $owner = User::factory()->owner()->create();

        SupplierProfile::create([
            'company_name' => 'Kejora Hardware Trading Sdn Bhd',
            'lhdn_tin' => 'C5544332211',
            'brn_ssm' => '202301004455',
            'sst_reg_no' => 'N10-2311-11002233',
            'msic_code' => '47520',
            'business_activity' => 'Hardware retail',
            'address' => '88 Jalan Tampin',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'phone' => '06-6771122',
            'email' => 'inv@kejora.my',
            'default_sst_rate' => 0.00,
            'einvoice_auto_threshold' => 100.00,
            'simulate_validation_error' => false,
            'simulated_error_code' => null,
        ]);

        $product = Product::create([
            'sku' => 'HW-SUP-01',
            'name' => 'Galvanized Nail 2in',
            'category' => 'Fasteners',
            'unit_type' => 'KG',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 4.00,
            'retail_selling_price' => 7.00,
            'stock_quantity' => 30,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        $order = Order::create([
            'user_id' => $owner->id,
            'customer_id' => null,
            'total_amount' => 14.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALIDATED',
            'lhdn_uin' => 'UIN-MY-TEST01',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_sold' => 'KG',
            'recorded_cost_price' => 4.00,
            'unit_price' => 7.00,
            'subtotal' => 14.00,
        ]);

        $this->actingAs($owner)
            ->get(route('invoice.show', $order->id))
            ->assertOk()
            ->assertSee('Kejora Hardware Trading Sdn Bhd')
            ->assertSee('C5544332211')
            ->assertSee('202301004455')
            ->assertSee('N10-2311-11002233')
            ->assertSee('MSIC: 47520');

        $order->load(['customer', 'user', 'items.product']);
        $pdfHtml = view('invoices.pdf', compact('order'))->render();
        $this->assertStringContainsString('Kejora Hardware Trading Sdn Bhd', $pdfHtml);
        $this->assertStringContainsString('C5544332211', $pdfHtml);
        $this->assertStringContainsString('N10-2311-11002233', $pdfHtml);
    }
}
