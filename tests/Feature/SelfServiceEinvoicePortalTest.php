<?php

namespace Tests\Feature;

use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SelfServiceEinvoicePortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    private function seedWalkInOrder(string $lhdnStatus = 'PENDING_CONSOLIDATION'): Order
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        SupplierProfile::firstOrCreate(
            ['lhdn_tin' => 'C2584910200'],
            [
                'company_name' => 'Senawang Hardware Sdn Bhd',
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
            ]
        );

        $product = Product::firstOrCreate(
            ['sku' => 'PRT-01'],
            [
                'name' => 'PVC Pipe 3m',
                'category' => 'Plumbing',
                'unit_type' => 'PIECE',
                'lhdn_class_code' => '020',
                'sst_type' => 'NONE',
                'sst_rate' => 0.00,
                'supplier_cost_price' => 10.00,
                'retail_selling_price' => 18.00,
                'stock_quantity' => 30,
                'low_stock_threshold' => 5,
                'status' => 'ACTIVE',
            ]
        );

        $order = Order::create([
            'user_id' => $cashier->id,
            'subtotal' => 36.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'total_amount' => 36.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'document_type_code' => '01',
            'lhdn_status' => $lhdnStatus,
            'claim_token' => bin2hex(random_bytes(32)),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_sold' => 'PIECE',
            'recorded_cost_price' => 10.00,
            'lhdn_class_code' => '020',
            'sst_rate' => 0.00,
            'tax_amount' => 0.00,
            'unit_price' => 18.00,
            'subtotal' => 36.00,
        ]);

        return $order;
    }

    public function test_public_portal_validates_tax_fields_and_blocks_invalid_or_closed_claims(): void
    {
        $this->get('/claim/nonexistent-token-999')->assertNotFound();

        $consolidated = $this->seedWalkInOrder('CONSOLIDATED');
        $this->postJson(route('portal.claim.store', ['token' => $consolidated->claim_token]), [
            'buyer_name' => 'Late Buyer',
            'buyer_tin' => 'C2584910200',
            'id_type' => 'BRN',
            'id_value' => '202401012345',
            'buyer_address' => '1 Jalan Test',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
        ])->assertStatus(422);

        $order = $this->seedWalkInOrder('PENDING_CONSOLIDATION');

        $this->get(route('portal.claim.show', ['token' => $order->claim_token]))
            ->assertOk()
            ->assertSee('SELF-SERVICE LHDN E-INVOICE PORTAL', false);

        // Reject malformed TIN & BRN
        $this->from(route('portal.claim.show', ['token' => $order->claim_token]))
            ->post(route('portal.claim.store', ['token' => $order->claim_token]), [
                'buyer_name' => 'Bad Buyer',
                'buyer_tin' => 'INVALID',
                'id_type' => 'BRN',
                'id_value' => '123',
                'buyer_address' => '1 Jalan Test',
                'postcode' => '70',
                'city' => 'Seremban',
                'state_code' => '99',
            ])
            ->assertSessionHasErrors(['buyer_tin', 'id_value', 'postcode', 'state_code']);

        // Valid submission creates PENDING request
        $this->post(route('portal.claim.store', ['token' => $order->claim_token]), [
            'buyer_name' => 'Maju Hardware Buyer Sdn Bhd',
            'buyer_tin' => 'c1234567890',
            'id_type' => 'BRN',
            'id_value' => '202201001122',
            'buyer_email' => 'tax@majubuyer.my',
            'buyer_phone' => '012-7778899',
            'buyer_address' => '55 Jalan Seremban',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
        ])->assertRedirect(route('portal.claim.show', ['token' => $order->claim_token]));

        $this->assertDatabaseHas('einvoice_requests', [
            'order_id' => $order->id,
            'buyer_tin' => 'C1234567890',
            'status' => 'PENDING',
        ]);

        // Duplicate active claim is blocked
        $this->postJson(route('portal.claim.store', ['token' => $order->claim_token]), [
            'buyer_name' => 'Duplicate Buyer',
            'buyer_tin' => 'C1234567890',
            'id_type' => 'BRN',
            'id_value' => '202201001122',
            'buyer_address' => '55 Jalan Seremban',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
        ])->assertStatus(422);
    }

    public function test_staff_approval_validates_einvoice_and_rejection_records_reason(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);
        $orderForApprove = $this->seedWalkInOrder('PENDING_CONSOLIDATION');

        $reqApprove = EinvoiceRequest::create([
            'order_id' => $orderForApprove->id,
            'claim_token' => $orderForApprove->claim_token,
            'buyer_name' => 'Approved Buyer Sdn Bhd',
            'buyer_tin' => 'C2584910200',
            'id_type' => 'BRN',
            'id_value' => '202401012345',
            'buyer_phone' => '012-3004000',
            'buyer_address' => '10 Jalan Merdeka',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'status' => 'PENDING',
        ]);

        $this->actingAs($cashier)
            ->postJson(route('customers.einvoice-requests.approve', $reqApprove->id))
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'lhdn_status' => 'VALID',
            ]);

        $orderForApprove->refresh();
        $reqApprove->refresh();
        $this->assertSame('VALID', $orderForApprove->lhdn_status);
        $this->assertTrue(Str::isUuid((string) $orderForApprove->lhdn_uuid));
        $this->assertNotNull($orderForApprove->customer_id);
        $this->assertSame('APPROVED', $reqApprove->status);
        $this->assertSame($cashier->id, $reqApprove->processed_by);

        // Rejection flow
        $orderForReject = $this->seedWalkInOrder('PENDING_CONSOLIDATION');
        $reqReject = EinvoiceRequest::create([
            'order_id' => $orderForReject->id,
            'claim_token' => $orderForReject->claim_token,
            'buyer_name' => 'Rejected Buyer',
            'buyer_tin' => 'C9999999999',
            'id_type' => 'BRN',
            'id_value' => '202401019999',
            'buyer_address' => '12 Jalan Test',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'status' => 'PENDING',
        ]);

        $this->actingAs($cashier)
            ->postJson(route('customers.einvoice-requests.reject', $reqReject->id), [
                'rejection_reason' => 'Buyer TIN does not match company SSM record',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'request_status' => 'REJECTED',
            ]);

        $this->assertDatabaseHas('einvoice_requests', [
            'id' => $reqReject->id,
            'status' => 'REJECTED',
            'rejection_reason' => 'Buyer TIN does not match company SSM record',
        ]);
    }
}
