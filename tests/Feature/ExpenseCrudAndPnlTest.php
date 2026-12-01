<?php

namespace Tests\Feature;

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
            ->assertSessionHas('success');

        $expense->refresh();
        $this->assertSame('MAINTENANCE', $expense->category);
        $this->assertEqualsWithDelta(210.00, (float) $expense->amount, 0.01);
        $this->assertSame('Lorry brake service', $expense->description);

        // Owner deletes expense
        $this->actingAs($owner)
            ->delete(route('expenses.destroy', $expense->id))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('shop_expenses', ['id' => $expense->id]);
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
            ->assertSee('categoryDoughnutChart', false);
    }
}
