<?php

namespace Tests\Feature;

use App\Models\ConsolidatedBatch;
use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\SupplierProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MonthlyConsolidationBatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_monthly_batcher_filters_eligible_receipts_prevents_double_batching_and_exports_ubl(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        // Cashier is blocked from Owner-only consolidation routes
        $this->actingAs($cashier)->getJson(route('consolidation.index'))->assertStatus(403);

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

        // 1. Eligible receipt in 2026-11 (#1): subtotal 50, tax 5, total 55
        $eligible1 = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 50.00,
            'tax_amount' => 5.00,
            'total_amount' => 55.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'document_type_code' => '01',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
        ]);
        Order::where('id', $eligible1->id)->update(['created_at' => '2026-11-10 10:00:00']);

        // 2. Eligible receipt in 2026-11 (#2): subtotal 30, tax 0, total 30
        $eligible2 = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 30.00,
            'tax_amount' => 0.00,
            'total_amount' => 30.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'document_type_code' => '01',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
        ]);
        Order::where('id', $eligible2->id)->update(['created_at' => '2026-11-18 14:00:00']);

        // 3. Excluded: CANCELLED in 2026-11
        $cancelled = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 99.00,
            'total_amount' => 99.00,
            'invoice_type' => 'STANDARD_RECEIPT',
            'document_type_code' => '01',
            'lhdn_status' => 'CANCELLED',
        ]);
        Order::where('id', $cancelled->id)->update(['created_at' => '2026-11-19 09:00:00']);

        // 4. Excluded: INVALID in 2026-11
        $invalid = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 88.00,
            'total_amount' => 88.00,
            'invoice_type' => 'LHDN_EINVOICE',
            'document_type_code' => '01',
            'lhdn_status' => 'INVALID',
        ]);
        Order::where('id', $invalid->id)->update(['created_at' => '2026-11-19 10:00:00']);

        // 5. Excluded: PENDING self-service e-Invoice claim in 2026-11
        $claimed = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 77.00,
            'total_amount' => 77.00,
            'invoice_type' => 'STANDARD_RECEIPT',
            'document_type_code' => '01',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
            'claim_token' => 'claim-token-excl',
        ]);
        Order::where('id', $claimed->id)->update(['created_at' => '2026-11-20 11:00:00']);
        EinvoiceRequest::create([
            'order_id' => $claimed->id,
            'claim_token' => 'claim-token-excl',
            'buyer_name' => 'Claiming Buyer',
            'buyer_tin' => 'C2584910200',
            'id_type' => 'BRN',
            'id_value' => '202401012345',
            'buyer_address' => '1 Jalan Claim',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'status' => 'PENDING',
        ]);

        // 6. Excluded: Different month (2026-10)
        $otherMonth = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 66.00,
            'total_amount' => 66.00,
            'invoice_type' => 'STANDARD_RECEIPT',
            'document_type_code' => '01',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
        ]);
        Order::where('id', $otherMonth->id)->update(['created_at' => '2026-10-15 12:00:00']);

        // Submit batch for 2026-11
        $this->actingAs($owner)
            ->postJson(route('consolidation.submit'), ['period' => '2026-11'])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'receipt_count' => 2,
            ]);

        $batch = ConsolidatedBatch::firstOrFail();
        $this->assertSame('2026-11', $batch->batch_period);
        $this->assertSame('EI00000000010', $batch->buyer_tin);
        $this->assertSame('004', $batch->classification_code);
        $this->assertSame(2, $batch->receipt_count);
        $this->assertSame('80.00', (string) $batch->total_subtotal);
        $this->assertSame('5.00', (string) $batch->total_tax);
        $this->assertSame('85.00', (string) $batch->total_grand);
        $this->assertTrue(Str::isUuid((string) $batch->lhdn_uuid));

        $this->assertSame('CONSOLIDATED', $eligible1->fresh()->lhdn_status);
        $this->assertSame('CONSOLIDATED', $eligible2->fresh()->lhdn_status);
        $this->assertSame($batch->id, $eligible1->fresh()->consolidated_batch_id);
        $this->assertSame('PENDING_CONSOLIDATION', $claimed->fresh()->lhdn_status);
        $this->assertSame('PENDING_CONSOLIDATION', $otherMonth->fresh()->lhdn_status);

        // Repeat run for 2026-11 must fail cleanly without double-batching
        $this->actingAs($owner)
            ->postJson(route('consolidation.submit'), ['period' => '2026-11'])
            ->assertStatus(422);

        // UBL JSON & XML exports
        $json = json_decode($this->actingAs($owner)->get(route('consolidation.ubl', ['batch' => $batch->id, 'format' => 'json']))->assertOk()->getContent(), true);
        $this->assertSame('EI00000000010', $json['Invoice'][0]['AccountingCustomerParty'][0]['Party'][0]['PartyIdentification'][0]['ID'][0]['_']);
        $this->assertSame('004', $json['Invoice'][0]['InvoiceLine'][0]['Item'][0]['CommodityClassification'][0]['ItemClassificationCode'][0]['_']);

        $xml = $this->actingAs($owner)->get(route('consolidation.ubl', ['batch' => $batch->id, 'format' => 'xml']))->assertOk()->getContent();
        $this->assertNotFalse(@simplexml_load_string($xml));
        $this->assertStringContainsString('EI00000000010', $xml);
        $this->assertStringContainsString('004', $xml);
    }
}
