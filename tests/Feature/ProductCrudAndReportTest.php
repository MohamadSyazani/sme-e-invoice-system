<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCrudAndReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        Cache::flush();
        Storage::fake('public');
        Http::fake(['*' => Http::response(['results' => [], 'hits' => [], 'photos' => []], 200)]);
    }

    public function test_product_create_and_edit_enforce_retail_gte_cost_and_sst_rules(): void
    {
        $owner = User::factory()->owner()->create();

        // Reject retail < cost and EXEMPT without exemption reason
        $this->actingAs($owner)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'name' => 'Copper Elbow 15mm',
                'sku' => 'PLM-001',
                'category' => 'Plumbing',
                'unit_type' => 'PIECE',
                'supplier_cost_price' => 10.00,
                'retail_selling_price' => 8.00,
                'stock_quantity' => 25,
                'low_stock_threshold' => 5,
                'lhdn_class_code' => '020',
                'sst_type' => 'EXEMPT',
                'sst_rate' => 6.00,
                'sst_exemption_reason' => '',
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors(['retail_selling_price', 'sst_exemption_reason']);

        // Create valid SALES_TAX product
        $this->actingAs($owner)
            ->post(route('products.store'), [
                'name' => 'Copper Elbow 15mm',
                'sku' => 'PLM-001',
                'category' => 'Plumbing',
                'unit_type' => 'PIECE',
                'supplier_cost_price' => 10.00,
                'retail_selling_price' => 15.00,
                'stock_quantity' => 25,
                'low_stock_threshold' => 5,
                'lhdn_class_code' => '020',
                'sst_type' => 'SALES_TAX',
                'sst_rate' => 10.00,
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'PLM-001')->firstOrFail();
        $this->assertSame('SALES_TAX', $product->sst_type);
        $this->assertSame('10.00', (string) $product->sst_rate);

        // Edit page loads and update forces sst_rate = 0.00 when switched to EXEMPT
        $this->actingAs($owner)
            ->get(route('products.edit', $product->id))
            ->assertOk()
            ->assertSee('Copper Elbow 15mm');

        $this->actingAs($owner)
            ->put(route('products.update', $product->id), [
                'name' => 'Copper Elbow 15mm Pro',
                'sku' => 'PLM-001',
                'category' => 'Plumbing',
                'unit_type' => 'PIECE',
                'supplier_cost_price' => 11.00,
                'retail_selling_price' => 16.00,
                'stock_quantity' => 30,
                'low_stock_threshold' => 6,
                'lhdn_class_code' => '020',
                'sst_type' => 'EXEMPT',
                'sst_rate' => 10.00,
                'sst_exemption_reason' => 'Building Infrastructure Schedule A',
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertSame('Copper Elbow 15mm Pro', $product->name);
        $this->assertSame('EXEMPT', $product->sst_type);
        $this->assertSame('0.00', (string) $product->sst_rate);
        $this->assertSame('Building Infrastructure Schedule A', $product->sst_exemption_reason);

        Http::assertNothingSent();
    }

    public function test_product_archive_and_restore_work_with_status_filters(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::create([
            'sku' => 'ARC-01',
            'name' => 'Old Paint Tin',
            'category' => 'Paint',
            'unit_type' => 'TIN',
            'lhdn_class_code' => '032',
            'sst_type' => 'NONE',
            'sst_rate' => 0.00,
            'supplier_cost_price' => 25.00,
            'retail_selling_price' => 35.00,
            'stock_quantity' => 12,
            'low_stock_threshold' => 4,
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($owner)->post(route('products.archive', $product->id))->assertRedirect(route('products.index'));
        $this->assertSame('ARCHIVED', $product->fresh()->status);

        $this->actingAs($owner)
            ->get(route('products.index', ['status' => 'active']))
            ->assertOk()
            ->assertDontSee('Old Paint Tin');

        $this->actingAs($owner)
            ->get(route('products.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Old Paint Tin');

        $this->actingAs($owner)->post(route('products.restore', $product->id))->assertRedirect(route('products.index', ['status' => 'active']));
        $this->assertSame('ACTIVE', $product->fresh()->status);
    }

    public function test_inventory_valuation_and_tax_breakdown_report_computes_exact_totals(): void
    {
        $owner = User::factory()->owner()->create();

        // Active healthy SKU: cost val = 10 * 15 = 150, retail val = 10 * 22 = 220
        Product::create([
            'sku' => 'VAL-01',
            'name' => 'YTL Cement 50kg',
            'category' => 'Cement',
            'unit_type' => 'BAG',
            'lhdn_class_code' => '008',
            'sst_type' => 'NONE',
            'sst_rate' => 0.00,
            'supplier_cost_price' => 15.00,
            'retail_selling_price' => 22.00,
            'stock_quantity' => 10,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        // Active low-stock SKU: cost val = 2 * 50 = 100, retail val = 2 * 70 = 140
        // Reorder target = 2 * 5 = 10; reorder qty = 10 - 2 = 8; reorder cost = 8 * 50 = 400
        Product::create([
            'sku' => 'VAL-02',
            'name' => 'Bosch Drill Bit Set',
            'category' => 'Tools',
            'unit_type' => 'SET',
            'lhdn_class_code' => '031',
            'sst_type' => 'SALES_TAX',
            'sst_rate' => 10.00,
            'supplier_cost_price' => 50.00,
            'retail_selling_price' => 70.00,
            'stock_quantity' => 2,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        // Archived SKU must be excluded from active inventory valuation
        Product::create([
            'sku' => 'VAL-99',
            'name' => 'Archived Item',
            'category' => 'Other',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '022',
            'sst_type' => 'NONE',
            'sst_rate' => 0.00,
            'supplier_cost_price' => 999.00,
            'retail_selling_price' => 1200.00,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
            'status' => 'ARCHIVED',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('products.report'))
            ->assertOk();

        $response->assertViewHas('activeSkuCount', 2);
        $response->assertViewHas('totalCostValuation', 250.00);
        $response->assertViewHas('totalRetailValuation', 360.00);
        $response->assertViewHas('potentialGrossMargin', 110.00);
        $response->assertViewHas('lowStockReorderCost', 400.00);

        $csvResponse = $this->actingAs($owner)
            ->get(route('products.report', ['export' => 'csv']))
            ->assertOk();

        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('YTL Cement 50kg', $csv);
        $this->assertStringContainsString('Bosch Drill Bit Set', $csv);
        $this->assertStringNotContainsString('Archived Item', $csv);
    }
}
