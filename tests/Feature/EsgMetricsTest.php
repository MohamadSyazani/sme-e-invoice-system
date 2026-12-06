<?php

namespace Tests\Feature;

use App\Models\ConsolidatedBatch;
use App\Models\Customer;
use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\ShopExpense;
use App\Models\User;
use App\Models\UserLoginLog;
use App\Services\EsgMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EsgMetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_esg_metrics_service_computes_exact_green_savings_and_renders_dashboard_widget(): void
    {
        $owner = User::factory()->owner()->create();
        /** @var EsgMetricsService $esgService */
        $esgService = app(EsgMetricsService::class);

        // Zero-delivery edge case check
        $emptyMetrics = $esgService->compute();
        $this->assertSame(0, $emptyMetrics['sheets_saved']);
        $this->assertSame(0.0, $emptyMetrics['fuel_rm_per_delivery']);

        // 1. Valid paperless counter order (Telegram dispatched count = 2) -> 2 sheets
        Order::create([
            'user_id' => $owner->id,
            'total_amount' => 120.00,
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALID',
            'is_paperless' => true,
            'telegram_dispatched_at' => now(),
            'telegram_dispatch_count' => 2,
        ]);

        // 2. Consolidated paperless counter order -> 2 sheets
        $batch = ConsolidatedBatch::create([
            'batch_period' => '2026-11',
            'batch_uin' => 'UIN-CONSOL-202611-01',
            'lhdn_uuid' => (string) Str::uuid(),
            'lhdn_long_id' => 'LONG-BATCH-01',
            'buyer_tin' => 'EI00000000010',
            'classification_code' => '004',
            'receipt_count' => 1,
            'total_subtotal' => 40.00,
            'total_tax' => 0.00,
            'total_grand' => 40.00,
            'status' => 'VALID',
            'submitted_by' => $owner->id,
            'submitted_at' => now(),
        ]);

        Order::create([
            'user_id' => $owner->id,
            'total_amount' => 40.00,
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'lhdn_status' => 'CONSOLIDATED',
            'consolidated_batch_id' => $batch->id,
            'is_paperless' => true,
        ]);

        // 3. Valid paperless site delivery order (Telegram dispatched count = 1) -> 3 sheets
        Order::create([
            'user_id' => $owner->id,
            'total_amount' => 500.00,
            'delivery_type' => 'SITE_DELIVERY',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALIDATED',
            'is_paperless' => true,
            'telegram_dispatched_at' => now(),
            'telegram_dispatch_count' => 1,
        ]);

        // 4. Valid non-paperless site delivery order -> 0 sheets saved, counts toward site deliveries
        Order::create([
            'user_id' => $owner->id,
            'total_amount' => 300.00,
            'delivery_type' => 'SITE_DELIVERY',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALID',
            'is_paperless' => false,
            'telegram_dispatch_count' => 0,
            'pdf_download_count' => 0,
        ]);

        // 5. Excluded CANCELLED order (must NOT count)
        Order::create([
            'user_id' => $owner->id,
            'total_amount' => 999.00,
            'delivery_type' => 'SITE_DELIVERY',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'CANCELLED',
            'is_paperless' => true,
            'telegram_dispatch_count' => 5,
        ]);

        // 6. Self-service claim request (APPROVED) linked to a PENDING_CONSOLIDATION order
        $claimedOrder = Order::create([
            'user_id' => $owner->id,
            'total_amount' => 60.00,
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
            'claim_token' => bin2hex(random_bytes(16)),
        ]);
        EinvoiceRequest::create([
            'order_id' => $claimedOrder->id,
            'claim_token' => $claimedOrder->claim_token,
            'buyer_name' => 'Green Contractor',
            'buyer_tin' => 'C2584910200',
            'id_type' => 'BRN',
            'id_value' => '202401012345',
            'buyer_address' => '1 Jalan Hijau',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'status' => 'APPROVED',
        ]);

        // 7. Transport fuel expenses = 120 + 80 = 200 across 2 valid site deliveries -> RM 100.00 / delivery
        ShopExpense::create([
            'recorded_by' => $owner->id,
            'category' => 'TRANSPORT_FUEL',
            'amount' => 120.00,
            'expense_date' => now()->toDateString(),
            'description' => 'Diesel Tank 1',
        ]);
        ShopExpense::create([
            'recorded_by' => $owner->id,
            'category' => 'TRANSPORT_FUEL',
            'amount' => 80.00,
            'expense_date' => now()->toDateString(),
            'description' => 'Diesel Tank 2',
        ]);
        ShopExpense::create([
            'recorded_by' => $owner->id,
            'category' => 'RENT',
            'amount' => 1500.00,
            'expense_date' => now()->toDateString(),
            'description' => 'Warehouse Rent',
        ]);

        $metrics = $esgService->compute();

        // 2 counter paperless (2 * 2 = 4) + 1 site delivery paperless (1 * 3 = 3) = 7 sheets
        $expectedSheets = (2 * (int) config('esg.sheets_per_counter_order'))
            + (1 * (int) config('esg.sheets_per_site_delivery'));

        $this->assertSame(3, $metrics['paperless_orders_count']);
        $this->assertSame(2, $metrics['site_delivery_orders_count']);
        $this->assertSame(3, $metrics['telegram_dispatches_count']);
        $this->assertSame(1, $metrics['self_service_claims_count']);
        $this->assertSame(1, $metrics['consolidated_receipts_count']);
        $this->assertSame(7, $expectedSheets);
        $this->assertSame($expectedSheets, $metrics['sheets_saved']);
        $this->assertEqualsWithDelta(round($expectedSheets * (float) config('esg.printing_cost_per_sheet_rm'), 2), $metrics['rm_printing_saved'], 0.001);
        $this->assertEqualsWithDelta(round($expectedSheets * (float) config('esg.co2_kg_per_sheet'), 3), $metrics['co2_kg_avoided'], 0.0001);
        $this->assertEqualsWithDelta(round($expectedSheets / (int) config('esg.sheets_per_tree'), 4), $metrics['trees_preserved'], 0.0001);
        $this->assertEqualsWithDelta(200.00, $metrics['fuel_expenses_rm'], 0.01);
        $this->assertEqualsWithDelta(100.00, $metrics['fuel_rm_per_delivery'], 0.01);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Paperless &amp; Green ESG Impact', false)
            ->assertSee('7 A4/NCR sheets saved')
            ->assertSee('RM 1.40')
            ->assertSee('0.032 kg')
            ->assertSee('RM 100.00');
    }

    public function test_esg_metrics_computes_environmental_social_and_governance_pillars_and_diesel_carbon(): void
    {
        $this->assertEqualsWithDelta(3.00, (float) config('esg.diesel_price_rm_per_litre'), 0.001);
        $this->assertEqualsWithDelta(2.68, (float) config('esg.co2_kg_per_diesel_litre'), 0.001);

        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        // Active contractors with credit facility vs archived contractor (must be excluded)
        Customer::create([
            'name' => 'Apex Builders Sdn Bhd',
            'phone' => '012-1112222',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 10000.00,
            'current_debt' => 2500.00,
            'status' => 'ACTIVE',
        ]);
        Customer::create([
            'name' => 'Seremban Civil Works',
            'phone' => '012-3334444',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 5000.00,
            'current_debt' => 1500.00,
            'status' => 'ACTIVE',
        ]);
        Customer::create([
            'name' => 'Archived Contractor',
            'phone' => '012-5556666',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 99999.00,
            'current_debt' => 88888.00,
            'status' => 'ARCHIVED',
        ]);

        // 2 valid paperless orders with LHDN UUIDs (protected on /verify/{uuid}), 1 pending non-paperless, 1 cancelled
        Order::create([
            'user_id' => $owner->id,
            'total_amount' => 150.00,
            'delivery_type' => 'SITE_DELIVERY',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALID',
            'lhdn_uuid' => (string) Str::uuid(),
            'is_paperless' => true,
        ]);
        Order::create([
            'user_id' => $owner->id,
            'total_amount' => 200.00,
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALIDATED',
            'lhdn_uuid' => (string) Str::uuid(),
            'is_paperless' => true,
        ]);
        Order::create([
            'user_id' => $cashier->id,
            'total_amount' => 30.00,
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
            'is_paperless' => false,
        ]);
        Order::create([
            'user_id' => $cashier->id,
            'total_amount' => 500.00,
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'CANCELLED',
            'lhdn_uuid' => (string) Str::uuid(),
            'is_paperless' => true,
        ]);

        // RM 150 diesel fuel expense -> 150 / 3.00 = 50.00 L -> 50.00 * 2.68 = 134.00 kg CO2e
        ShopExpense::create([
            'recorded_by' => $owner->id,
            'category' => 'TRANSPORT_FUEL',
            'amount' => 150.00,
            'expense_date' => now()->toDateString(),
            'description' => 'Lorry Diesel Refill',
        ]);

        // Login audit events
        UserLoginLog::create([
            'user_id' => $owner->id,
            'login_at' => now(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
        ]);
        UserLoginLog::create([
            'user_id' => $cashier->id,
            'login_at' => now(),
            'ip_address' => '127.0.0.2',
            'user_agent' => 'PHPUnit',
        ]);

        /** @var EsgMetricsService $esgService */
        $esgService = app(EsgMetricsService::class);
        $metrics = $esgService->compute();

        // 2 paperless out of 3 non-cancelled = 66.7%
        $this->assertEqualsWithDelta(66.7, $metrics['digital_adoption_rate'], 0.1);
        $this->assertEqualsWithDelta(50.00, $metrics['diesel_litres_estimated'], 0.01);
        $this->assertEqualsWithDelta(134.00, $metrics['delivery_co2_kg'], 0.01);

        $this->assertSame(2, $metrics['active_credit_contractors_count']);
        $this->assertEqualsWithDelta(15000.00, $metrics['sme_credit_facility_rm'], 0.01);
        $this->assertEqualsWithDelta(4000.00, $metrics['sme_credit_utilized_rm'], 0.01);
        $this->assertSame(2, $metrics['public_pii_masked_verified_count']);

        // 2 valid/consolidated out of 3 non-cancelled = 66.7%
        $this->assertEqualsWithDelta(66.7, $metrics['lhdn_compliance_rate'], 0.1);
        $this->assertSame(2, $metrics['login_audit_events_count']);
        $this->assertTrue($metrics['immutable_records_enforced']);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('E · Environmental')
            ->assertSee('S · Social')
            ->assertSee('G · Governance')
            ->assertSee('Delivery Carbon Footprint Tracking')
            ->assertSee('134.00 kg CO2e')
            ->assertSee('50.00 L est. diesel')
            ->assertSee('RM 15,000.00')
            ->assertSee('Enforced: Soft-Archive + 72h LHDN Lock');
    }
}
