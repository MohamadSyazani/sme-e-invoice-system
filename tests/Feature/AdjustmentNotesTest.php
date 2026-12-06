<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdjustmentNotesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    private function seedValidParentOrder(string $paymentStatus = 'PAID'): array
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        SupplierProfile::create([
            'company_name' => 'Senawang Hardware Sdn Bhd',
            'lhdn_tin' => 'C2584910200',
            'brn_ssm' => '202401012345',
            'msic_code' => '47520',
            'business_activity' => 'Hardware retail',
            'address' => '18 Jalan Perusahaan',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'phone' => '06-6778899',
            'email' => 'tax@senawang.my',
            'default_sst_rate' => 0.00,
            'einvoice_auto_threshold' => 100.00,
            'simulate_validation_error' => false,
        ]);

        $customer = Customer::create([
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
            'credit_limit' => 5000.00,
            'current_debt' => 0.00,
            'loyalty_points' => 0,
            'status' => 'ACTIVE',
        ]);

        $product = Product::create([
            'sku' => 'ADJ-01',
            'name' => 'YTL Cement 50kg',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'lhdn_class_code' => '008',
            'sst_type' => 'SALES_TAX',
            'sst_rate' => 10.00,
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 25.00,
            'stock_quantity' => 50,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        // 4 bags * RM 25 = RM 100 subtotal + RM 10 SST = RM 110.00
        $this->actingAs($cashier)
            ->post(route('pos.checkout'), [
                'customer_id' => $customer->id,
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 4, 'price' => 25.00, 'sale_mode' => 'BASE'],
                ]),
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentStatus === 'CREDIT_HUTANG' ? 'CREDIT_TERM' : 'CASH',
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect();

        $order = Order::with('items')->firstOrFail();

        return [$cashier, $customer->fresh(), $product->fresh(), $order];
    }

    public function test_credit_debit_and_refund_notes_link_parent_uuid_adjust_hutang_stock_and_export_ubl(): void
    {
        [$cashier, $customer, $product, $parent] = $this->seedValidParentOrder('CREDIT_HUTANG');

        // Stock after sale = 46; debt = 110.00
        $this->assertSame(46, $product->stock_quantity);
        $this->assertSame('110.00', (string) $customer->current_debt);

        $parentItem = $parent->items->firstOrFail();

        // 1. Issue Credit Note (02) returning 2 bags with restore_stock=1 -> subtotal 50 + 5 SST = 55.00
        $this->actingAs($cashier)
            ->postJson(route('invoice.adjust.store', $parent->id), [
                'document_type_code' => '02',
                'adjustment_reason' => 'Returned 2 damaged cement bags from site',
                'restore_stock' => true,
                'lines' => [
                    ['order_item_id' => $parentItem->id, 'quantity' => 2],
                ],
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'document_type_code' => '02',
                'lhdn_status' => 'VALID',
            ]);

        $creditNote = Order::where('document_type_code', '02')->firstOrFail();
        $this->assertSame($parent->id, $creditNote->original_order_id);
        $this->assertSame($parent->lhdn_uuid, $creditNote->original_lhdn_uuid);
        $this->assertTrue(Str::isUuid((string) $creditNote->lhdn_uuid));
        $this->assertSame('55.00', (string) $creditNote->total_amount);

        // Stock restored 46 -> 48; Hutang reduced 110.00 -> 55.00
        $this->assertSame(48, $product->fresh()->stock_quantity);
        $this->assertSame('55.00', (string) $customer->fresh()->current_debt);

        // UBL JSON & XML include BillingReference and InvoiceTypeCode 02
        $ublJson = json_decode($this->actingAs($cashier)->get(route('invoice.ubl', ['order' => $creditNote->id, 'format' => 'json']))->assertOk()->getContent(), true);
        $this->assertSame('02', $ublJson['Invoice'][0]['InvoiceTypeCode'][0]['_']);
        $this->assertSame($parent->lhdn_uuid, $ublJson['Invoice'][0]['BillingReference'][0]['InvoiceDocumentReference'][0]['UUID'][0]['_']);

        $ublXml = $this->actingAs($cashier)->get(route('invoice.ubl', ['order' => $creditNote->id, 'format' => 'xml']))->assertOk()->getContent();
        $this->assertStringContainsString('BillingReference', $ublXml);
        $this->assertStringContainsString($parent->lhdn_uuid, $ublXml);

        // 2. Issue Debit Note (03) for extra RM 20.00 + SST 2.00 = RM 22.00
        $this->actingAs($cashier)
            ->postJson(route('invoice.adjust.store', $parent->id), [
                'document_type_code' => '03',
                'adjustment_reason' => 'Additional crane unloading surcharge',
                'adjustment_amount' => 20.00,
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'document_type_code' => '03',
                'lhdn_status' => 'VALID',
            ]);

        // 3. Issue Refund Note (04) returning 1 bag (RM 27.50) without restoring stock
        $this->actingAs($cashier)
            ->postJson(route('invoice.adjust.store', $parent->id), [
                'document_type_code' => '04',
                'adjustment_reason' => 'Cash refund for 1 short-delivered bag',
                'restore_stock' => false,
                'lines' => [
                    ['order_item_id' => $parentItem->id, 'quantity' => 1],
                ],
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'document_type_code' => '04',
                'lhdn_status' => 'VALID',
            ]);

        $this->assertSame(48, $product->fresh()->stock_quantity);
    }

    public function test_adjustment_notes_reject_ineligible_parents_and_excess_credit_amounts(): void
    {
        [$cashier, $customer, $product, $validParent] = $this->seedValidParentOrder('PAID');

        // Credit note exceeding parent total (110.00) must fail
        $this->actingAs($cashier)
            ->postJson(route('invoice.adjust.store', $validParent->id), [
                'document_type_code' => '02',
                'adjustment_reason' => 'Over-credited amount test',
                'adjustment_amount' => 150.00,
            ])
            ->assertStatus(422);

        // Cancelled parent order must fail
        $cancelled = Order::create([
            'user_id' => $cashier->id,
            'customer_id' => $customer->id,
            'subtotal' => 50.00,
            'total_amount' => 50.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'CANCELLED',
            'lhdn_uuid' => (string) Str::uuid(),
        ]);
        OrderItem::create([
            'order_id' => $cancelled->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_sold' => 'BAG',
            'recorded_cost_price' => 15.00,
            'lhdn_class_code' => '008',
            'sst_rate' => 0.00,
            'tax_amount' => 0.00,
            'unit_price' => 25.00,
            'subtotal' => 50.00,
        ]);

        $this->actingAs($cashier)
            ->postJson(route('invoice.adjust.store', $cancelled->id), [
                'document_type_code' => '02',
                'adjustment_reason' => 'Should fail on cancelled invoice',
                'adjustment_amount' => 25.00,
            ])
            ->assertStatus(422);

        // Pending consolidation parent order must fail
        $pending = Order::create([
            'user_id' => $cashier->id,
            'subtotal' => 25.00,
            'total_amount' => 25.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'document_type_code' => '01',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
        ]);

        $this->actingAs($cashier)
            ->postJson(route('invoice.adjust.store', $pending->id), [
                'document_type_code' => '04',
                'adjustment_reason' => 'Should fail on pending receipt',
                'adjustment_amount' => 10.00,
            ])
            ->assertStatus(422);
    }
}
