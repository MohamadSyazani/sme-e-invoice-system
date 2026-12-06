<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UblExportAndQrVerifyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    private function createValidatedOrder(): Order
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        SupplierProfile::create([
            'company_name' => 'Senawang Hardware Sdn Bhd',
            'lhdn_tin' => 'C2584910200',
            'brn_ssm' => '202401012345',
            'sst_reg_no' => 'W10-2401-12345678',
            'msic_code' => '47520',
            'business_activity' => 'Hardware retail',
            'address' => 'Lot 18 Jalan Perusahaan',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'phone' => '06-6778899',
            'email' => 'tax@senawang.my',
            'default_sst_rate' => 0.00,
            'einvoice_auto_threshold' => 100.00,
            'simulate_validation_error' => false,
        ]);

        $buyer = Customer::create([
            'name' => 'Ahmad Construction Sdn Bhd',
            'phone' => '012-9876543',
            'lhdn_tin' => 'C4455667788',
            'id_type' => 'BRN',
            'id_value' => '202101009876',
            'address_line' => '99 Secret Street Taman Jaya',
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
            'sku' => 'UBL-01',
            'name' => 'Power Drill Pro',
            'category' => 'Tools',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '031',
            'sst_type' => 'SALES_TAX',
            'sst_rate' => 10.00,
            'supplier_cost_price' => 80.00,
            'retail_selling_price' => 120.00,
            'stock_quantity' => 15,
            'low_stock_threshold' => 3,
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($cashier)
            ->post(route('pos.checkout'), [
                'customer_id' => $buyer->id,
                'cart_data' => json_encode([
                    ['id' => $product->id, 'qty' => 2, 'price' => 120.00, 'sale_mode' => 'BASE'],
                ]),
                'invoice_type' => 'LHDN_EINVOICE',
            ])
            ->assertRedirect();

        return Order::with(['customer', 'items.product'])->firstOrFail();
    }

    public function test_ubl_json_and_xml_exports_contain_required_myinvois_fields(): void
    {
        $owner = User::factory()->owner()->create();
        $order = $this->createValidatedOrder();

        $jsonResponse = $this->actingAs($owner)
            ->get(route('invoice.ubl', ['order' => $order->id, 'format' => 'json']))
            ->assertOk();

        $this->assertStringContainsString('application/json', (string) $jsonResponse->headers->get('content-type'));
        $ublJson = json_decode($jsonResponse->getContent(), true);
        $this->assertIsArray($ublJson);

        $invoice = $ublJson['Invoice'][0];
        $this->assertSame($order->lhdn_uuid, $invoice['UUID'][0]['_']);
        $this->assertSame('01', $invoice['InvoiceTypeCode'][0]['_']);
        $this->assertSame('47520', $invoice['AccountingSupplierParty'][0]['Party'][0]['IndustryClassificationCode'][0]['_']);
        $this->assertSame('C2584910200', $invoice['AccountingSupplierParty'][0]['Party'][0]['PartyIdentification'][0]['ID'][0]['_']);
        $this->assertSame('031', $invoice['InvoiceLine'][0]['Item'][0]['CommodityClassification'][0]['ItemClassificationCode'][0]['_']);
        $this->assertEquals(24.0, $invoice['TaxTotal'][0]['TaxAmount'][0]['_']);

        $xmlResponse = $this->actingAs($owner)
            ->get(route('invoice.ubl', ['order' => $order->id, 'format' => 'xml']))
            ->assertOk();

        $this->assertStringContainsString('application/xml', (string) $xmlResponse->headers->get('content-type'));
        $xmlString = $xmlResponse->getContent();
        $parsedXml = @simplexml_load_string($xmlString);
        $this->assertNotFalse($parsedXml);
        $this->assertStringContainsString('C2584910200', $xmlString);
        $this->assertStringContainsString($order->lhdn_uuid, $xmlString);
    }

    public function test_pdf_download_streams_pdf_and_increments_download_counter(): void
    {
        $owner = User::factory()->owner()->create();
        $order = $this->createValidatedOrder();

        $this->assertSame(0, $order->pdf_download_count);

        $response = $this->actingAs($owner)
            ->get(route('invoice.pdf', $order->id))
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame(1, $order->fresh()->pdf_download_count);
    }

    public function test_public_verify_route_renders_status_masks_buyer_pii_and_returns_404_for_unknown_uuid(): void
    {
        $order = $this->createValidatedOrder();

        // Unauthenticated public verification works
        $this->get(route('invoice.verify', ['uuid' => $order->lhdn_uuid]))
            ->assertOk()
            ->assertSee($order->lhdn_uuid)
            ->assertSee('VALID')
            ->assertSee('C2584910200')
            ->assertSee('Ah*** Co********** Sd* Bh*')
            ->assertDontSee('012-9876543')
            ->assertDontSee('202101009876')
            ->assertDontSee('99 Secret Street Taman Jaya');

        $this->get(route('invoice.verify', ['uuid' => '00000000-0000-0000-0000-000000000000']))
            ->assertNotFound();
    }
}
