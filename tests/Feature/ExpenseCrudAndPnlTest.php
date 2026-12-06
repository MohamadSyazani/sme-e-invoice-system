<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EinvoiceRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShopExpense;
use App\Models\User;
use App\Services\FinancialReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseCrudAndPnlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_owner_can_create_edit_and_delete_expenses_while_cashier_is_blocked(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        // Cashier blocked from storing, updating, and deleting
        $this->actingAs($cashier)
            ->postJson(route('dashboard.expenses.store'), [
                'category' => 'RENT',
                'amount' => 500,
                'expense_date' => now()->toDateString(),
                'description' => 'Unauthorized rent',
            ])
            ->assertStatus(403);

        // Validation rejects invalid category & non-positive amount
        $this->actingAs($owner)
            ->from(route('dashboard'))
            ->post(route('dashboard.expenses.store'), [
                'category' => 'INVALID_CAT',
                'amount' => 0,
                'expense_date' => now()->toDateString(),
                'description' => '',
            ])
            ->assertSessionHasErrors(['category', 'amount', 'description']);

        // Owner creates expense
        $this->actingAs($owner)
            ->post(route('dashboard.expenses.store'), [
                'category' => 'TRANSPORT_FUEL',
                'amount' => 145.50,
                'expense_date' => '2026-11-15',
                'description' => 'Petronas Diesel Lorry A',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('active_tab', 'expenses')
            ->assertSessionHas('success');

        $expense = ShopExpense::firstOrFail();
        $this->assertSame('TRANSPORT_FUEL', $expense->category);
        $this->assertEqualsWithDelta(145.50, (float) $expense->amount, 0.01);

        // Cashier blocked from edit/delete
        $this->actingAs($cashier)
            ->put(route('expenses.update', $expense->id), [
                'category' => 'UTILITIES',
                'amount' => 99.00,
                'expense_date' => '2026-11-15',
                'description' => 'Blocked edit',
            ])
            ->assertRedirect(route('pos'));

        $this->actingAs($cashier)
            ->deleteJson(route('expenses.destroy', $expense->id))
            ->assertStatus(403);

        // Owner updates expense
        $this->actingAs($owner)
            ->put(route('expenses.update', $expense->id), [
                'category' => 'MAINTENANCE',
                'amount' => 210.00,
                'expense_date' => '2026-11-16',
                'description' => 'Lorry brake service',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('active_tab', 'expenses')
            ->assertSessionHas('success');

        $expense->refresh();
        $this->assertSame('MAINTENANCE', $expense->category);
        $this->assertEqualsWithDelta(210.00, (float) $expense->amount, 0.01);
        $this->assertSame('Lorry brake service', $expense->description);

        // Owner deletes expense
        $this->actingAs($owner)
            ->delete(route('expenses.destroy', $expense->id))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('active_tab', 'expenses')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('shop_expenses', ['id' => $expense->id]);

        // ?tab=expenses activates Tab 2 directly on dashboard
        $this->actingAs($owner)
            ->get(route('dashboard', ['tab' => 'expenses']))
            ->assertOk()
            ->assertSee('id="dashboardTabs"', false)
            ->assertSee('id="tab-expenses-btn"', false)
            ->assertSee('tab-pane fade show active" id="tab-expenses"', false);
    }

    public function test_financial_report_excludes_cancelled_invalid_draft_subtracts_sst_and_applies_adjustment_notes(): void
    {
        $owner = User::factory()->owner()->create();

        $cement = Product::create([
            'sku' => 'PNL-CEM-01',
            'name' => 'Portland Cement',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'lhdn_class_code' => '022',
            'sst_type' => 'SALES_TAX',
            'sst_rate' => 10.00,
            'supplier_cost_price' => 10.00,
            'retail_selling_price' => 20.00,
            'stock_quantity' => 100,
            'low_stock_threshold' => 10,
            'status' => 'ACTIVE',
        ]);

        // 1. Valid Invoice (01): ex-tax 200, SST 20, total 220, COGS = 10 * 10 = 100
        $validInvoice = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 200.00,
            'tax_amount' => 20.00,
            'total_amount' => 220.00,
            'document_type_code' => '01',
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALID',
        ]);
        OrderItem::create([
            'order_id' => $validInvoice->id,
            'product_id' => $cement->id,
            'quantity' => 10,
            'unit_sold' => 'BAG',
            'recorded_cost_price' => 10.00,
            'lhdn_class_code' => '022',
            'sst_rate' => 10.00,
            'tax_amount' => 20.00,
            'unit_price' => 20.00,
            'subtotal' => 200.00,
        ]);

        // 2. Credit Note (02): -50 ex-tax, -5 SST
        Order::create([
            'user_id' => $owner->id,
            'subtotal' => 50.00,
            'tax_amount' => 5.00,
            'total_amount' => 55.00,
            'document_type_code' => '02',
            'original_order_id' => $validInvoice->id,
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALID',
        ]);

        // 3. Debit Note (03): +30 ex-tax, +3 SST
        Order::create([
            'user_id' => $owner->id,
            'subtotal' => 30.00,
            'tax_amount' => 3.00,
            'total_amount' => 33.00,
            'document_type_code' => '03',
            'original_order_id' => $validInvoice->id,
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALID',
        ]);

        // 4. Refund Note (04): -20 ex-tax, -2 SST
        Order::create([
            'user_id' => $owner->id,
            'subtotal' => 20.00,
            'tax_amount' => 2.00,
            'total_amount' => 22.00,
            'document_type_code' => '04',
            'original_order_id' => $validInvoice->id,
            'invoice_type' => 'LHDN_EINVOICE',
            'lhdn_status' => 'VALID',
        ]);

        // 5. Excluded orders: CANCELLED, INVALID, DRAFT (plus items that must not pollute COGS or categories)
        foreach (['CANCELLED', 'INVALID', 'DRAFT'] as $idx => $excludedStatus) {
            $excludedOrder = Order::create([
                'user_id' => $owner->id,
                'subtotal' => 500.00,
                'tax_amount' => 50.00,
                'total_amount' => 550.00,
                'document_type_code' => '01',
                'invoice_type' => 'LHDN_EINVOICE',
                'lhdn_status' => $excludedStatus,
            ]);
            OrderItem::create([
                'order_id' => $excludedOrder->id,
                'product_id' => $cement->id,
                'quantity' => 5 + $idx,
                'unit_sold' => 'BAG',
                'recorded_cost_price' => 10.00,
                'unit_price' => 100.00,
                'subtotal' => 500.00,
            ]);
        }

        // 6. Operating expense: RM 40 today
        ShopExpense::create([
            'recorded_by' => $owner->id,
            'category' => 'UTILITIES',
            'amount' => 40.00,
            'expense_date' => Carbon::today()->toDateString(),
            'description' => 'TNB Electricity',
        ]);

        // 7. Out-of-range historical order (30 days ago) for period filter test
        $oldProduct = Product::create([
            'sku' => 'PNL-PIPE-02',
            'name' => 'Old Plumbing Pipe',
            'category' => 'Plumbing',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 5.00,
            'retail_selling_price' => 10.00,
            'stock_quantity' => 50,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);
        $oldOrder = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 100.00,
            'tax_amount' => 0.00,
            'total_amount' => 100.00,
            'document_type_code' => '01',
            'invoice_type' => 'STANDARD_RECEIPT',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
        ]);
        Order::where('id', $oldOrder->id)->update(['created_at' => Carbon::now()->subDays(45)]);
        OrderItem::create([
            'order_id' => $oldOrder->id,
            'product_id' => $oldProduct->id,
            'quantity' => 10,
            'unit_sold' => 'PIECE',
            'recorded_cost_price' => 5.00,
            'unit_price' => 10.00,
            'subtotal' => 100.00,
        ]);

        /** @var FinancialReportService $reportService */
        $reportService = app(FinancialReportService::class);

        // Filtered strictly to today: excludes the 45-day-old order
        $todayStr = Carbon::today()->toDateString();
        $filtered = $reportService->summarize($todayStr, $todayStr);

        // Net Revenue = 200 - 50 + 30 - 20 = 160.00; SST = 20 - 5 + 3 - 2 = 16.00
        $this->assertEqualsWithDelta(160.00, $filtered['net_revenue'], 0.01);
        $this->assertEqualsWithDelta(16.00, $filtered['sst_collected'], 0.01);
        $this->assertEqualsWithDelta(100.00, $filtered['total_cogs'], 0.01);
        $this->assertEqualsWithDelta(60.00, $filtered['gross_profit'], 0.01);
        $this->assertEqualsWithDelta(40.00, $filtered['total_expenses'], 0.01);
        $this->assertEqualsWithDelta(20.00, $filtered['net_profit'], 0.01);

        $this->assertCount(6, $filtered['monthly_series']['labels']);
        $this->assertCount(6, $filtered['monthly_series']['revenue']);
        $this->assertSame(['Cement'], $filtered['category_series']['labels']);
        $this->assertEqualsWithDelta([200.00], $filtered['category_series']['values'], 0.01);
        $this->assertSame(6, $filtered['lhdn_compliance']['total_non_cancelled']);
        $this->assertSame(4, $filtered['lhdn_compliance']['compliant_count']);
        $this->assertEqualsWithDelta(66.7, $filtered['lhdn_compliance']['compliance_rate_pct'], 0.1);

        // Unfiltered includes today + 45 days ago (+100 revenue, +50 COGS)
        $unfiltered = $reportService->summarize();
        $this->assertEqualsWithDelta(260.00, $unfiltered['net_revenue'], 0.01);
        $this->assertEqualsWithDelta(150.00, $unfiltered['total_cogs'], 0.01);
        $this->assertEqualsWithDelta(70.00, $unfiltered['net_profit'], 0.01);

        // Dashboard renders Chart.js canvases and period-filtered P&L numbers
        $this->actingAs($owner)
            ->get(route('dashboard', ['start_date' => $todayStr, 'end_date' => $todayStr]))
            ->assertOk()
            ->assertSee('RM 160.00')
            ->assertSee('RM 16.00')
            ->assertSee('RM 20.00')
            ->assertSee('monthlyPnlChart', false)
            ->assertSee('lhdnComplianceChart', false);
    }

    public function test_dashboard_analytics_takeaway_attention_strip_consolidation_deadline_and_product_category_margins(): void
    {
        $owner = User::factory()->owner()->create();
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        $cement = Product::create([
            'sku' => 'CAT-CEM-01',
            'name' => 'Cement Bag',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 20.00,
            'stock_quantity' => 3,
            'low_stock_threshold' => 10,
            'status' => 'ACTIVE',
        ]);

        $paint = Product::create([
            'sku' => 'CAT-PNT-01',
            'name' => 'Gloss Paint',
            'category' => 'Paint',
            'unit_type' => 'TIN',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 40.00,
            'retail_selling_price' => 80.00,
            'stock_quantity' => 30,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        Customer::create([
            'name' => 'High Risk Contractor',
            'phone' => '012-7778888',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 1000.00,
            'current_debt' => 850.00,
            'status' => 'ACTIVE',
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 5, 10, 0, 0, 'Asia/Kuala_Lumpur'));

        try {
            // November 2026: Revenue 200, COGS 150 (25.0% margin), OpEx 40 (20.0% ratio)
            $novOrder = Order::create([
                'user_id' => $owner->id,
                'subtotal' => 200.00,
                'tax_amount' => 0.00,
                'total_amount' => 200.00,
                'document_type_code' => '01',
                'invoice_type' => 'STANDARD_RECEIPT',
                'lhdn_status' => 'PENDING_CONSOLIDATION',
            ]);
            Order::where('id', $novOrder->id)->update(['created_at' => Carbon::create(2026, 11, 15, 12, 0, 0, 'Asia/Kuala_Lumpur')]);
            OrderItem::create([
                'order_id' => $novOrder->id,
                'product_id' => $cement->id,
                'quantity' => 10,
                'unit_sold' => 'BAG',
                'recorded_cost_price' => 15.00,
                'unit_price' => 20.00,
                'subtotal' => 200.00,
            ]);
            ShopExpense::create([
                'recorded_by' => $owner->id,
                'category' => 'UTILITIES',
                'amount' => 40.00,
                'expense_date' => '2026-11-18',
                'description' => 'Nov TNB',
            ]);

            // December 2026: Revenue 400, COGS 200 (50.0% margin, +25.0 pts), OpEx 40 (10.0% ratio, -10.0 pts)
            $decOrder = Order::create([
                'user_id' => $owner->id,
                'subtotal' => 400.00,
                'tax_amount' => 0.00,
                'total_amount' => 400.00,
                'document_type_code' => '01',
                'invoice_type' => 'LHDN_EINVOICE',
                'lhdn_status' => 'VALID',
            ]);
            OrderItem::create([
                'order_id' => $decOrder->id,
                'product_id' => $paint->id,
                'quantity' => 5,
                'unit_sold' => 'TIN',
                'recorded_cost_price' => 40.00,
                'unit_price' => 80.00,
                'subtotal' => 400.00,
            ]);
            ShopExpense::create([
                'recorded_by' => $owner->id,
                'category' => 'RENT',
                'amount' => 40.00,
                'expense_date' => '2026-12-02',
                'description' => 'Dec Rent',
            ]);

            // Invalid invoice + pending buyer claim for Needs Attention strip
            $claimOrder = Order::create([
                'user_id' => $owner->id,
                'subtotal' => 50.00,
                'tax_amount' => 0.00,
                'total_amount' => 50.00,
                'document_type_code' => '01',
                'invoice_type' => 'STANDARD_RECEIPT',
                'lhdn_status' => 'INVALID',
            ]);
            EinvoiceRequest::create([
                'order_id' => $claimOrder->id,
                'claim_token' => bin2hex(random_bytes(16)),
                'buyer_name' => 'Pending Claim Buyer',
                'buyer_tin' => 'C2584910200',
                'id_type' => 'BRN',
                'id_value' => '202401012345',
                'buyer_address' => '1 Jalan Test',
                'postcode' => '70450',
                'city' => 'Seremban',
                'state_code' => '05',
                'status' => 'PENDING',
            ]);

            $dashboardResponse = $this->actingAs($owner)->get(route('dashboard'));
            $dashboardResponse->assertOk()
                ->assertSee('Needs Attention')
                ->assertSee('Pending Buyer Claims')
                ->assertSee('Unbatched Walk-In Receipts')
                ->assertSee('Invalid / Draft Invoices')
                ->assertSee('Low-Stock SKUs')
                ->assertSee('High-Risk Hutang (&gt;=80%)', false)
                ->assertSee('Dec 2026 gross margin is 50.0% (+25.0 pts vs Nov 2026) with OpEx at 10.0% of net revenue (-10.0 pts vs Nov 2026).')
                ->assertSee('LHDN E-Invoice Compliance Breakdown')
                ->assertSee('2 days remaining')
                ->assertSee('Daily Operations')
                ->assertSee('Admin &amp; Compliance', false)
                ->assertSee('Settings &amp; Staff', false);

            // Consolidation page on Dec 5 shows 2 days remaining for Nov 2026
            $this->actingAs($owner)
                ->get(route('consolidation.index', ['period' => '2026-11']))
                ->assertOk()
                ->assertSee('LHDN 7-Day Monthly Consolidation Deadline (November 2026)')
                ->assertSee('07 Dec 2026')
                ->assertSee('2 days remaining');

            // Advance clock past Dec 7 -> Dec 10 shows Overdue by 3 days
            Carbon::setTestNow(Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Kuala_Lumpur'));

            $this->actingAs($owner)
                ->get(route('consolidation.index', ['period' => '2026-11']))
                ->assertOk()
                ->assertSee('Overdue by 3 days');

            // Products report shows Category Sales & Gross Margin % Breakdown
            $this->actingAs($owner)
                ->get(route('products.report'))
                ->assertOk()
                ->assertSee('Category Sales &amp; Gross Margin % Breakdown', false)
                ->assertSee('categoryDoughnutChart', false)
                ->assertSee('Paint')
                ->assertSee('50.0%')
                ->assertSee('Cement')
                ->assertSee('25.0%');

            // Cashier sidebar shows only 3 links and hides Owner-only section
            $cashierPos = $this->actingAs($cashier)->get(route('pos'));
            $cashierPos->assertOk()
                ->assertSee('POS Counter')
                ->assertSee('E-Invoices &amp; Orders', false)
                ->assertSee('Customers')
                ->assertDontSee('Admin &amp; Compliance', false)
                ->assertDontSee('Settings &amp; Staff', false)
                ->assertDontSee('Owner Dashboard');
        } finally {
            Carbon::setTestNow();
        }
    }
}
