<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_public_portal_shows_active_products_and_bulk_promos_without_leaking_cost_price(): void
    {
        Product::create([
            'sku' => 'CEM-50',
            'name' => 'Portland Cement 50kg',
            'category' => 'Cement & Building',
            'unit_type' => 'BAG',
            'bulk_unit_type' => 'PALLET',
            'bulk_conversion_rate' => 40,
            'supplier_cost_price' => 17.53,
            'retail_selling_price' => 23.00,
            'bulk_selling_price' => 880.00,
            'stock_quantity' => 200,
            'low_stock_threshold' => 40,
            'status' => 'ACTIVE',
        ]);

        Product::create([
            'sku' => 'ARC-01',
            'name' => 'Discontinued Secret Item',
            'category' => 'Tools',
            'unit_type' => 'PIECE',
            'supplier_cost_price' => 99.11,
            'retail_selling_price' => 150.00,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
            'status' => 'ARCHIVED',
        ]);

        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Portland Cement 50kg')
            ->assertSee('SAVE RM 40.00')
            ->assertSee('RM 880.00')
            ->assertSee(route('portal.about'))
            ->assertSee(route('login'))
            ->assertDontSee('17.53')
            ->assertDontSee('Discontinued Secret Item');
    }

    public function test_about_page_renders_company_profile_story_trust_and_cta(): void
    {
        $this->get(route('portal.about'))
            ->assertStatus(200)
            ->assertSee('Company Information')
            ->assertSee('Our Founding Story')
            ->assertSee('What We Offer')
            ->assertSee('Trusted by Local Contractors')
            ->assertSee('How Our Store Goes Paperless')
            ->assertSee('Browse Catalog')
            ->assertSee(route('portal.home'))
            ->assertSee(route('login'));
    }

    public function test_staff_login_page_is_accessible_at_login_route(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('SME Hardware POS')
            ->assertSee(route('portal.home'));
    }

    public function test_loyalty_points_lookup_requires_matching_phone_and_trade_code_and_masks_pii(): void
    {
        $customer = Customer::create([
            'name' => 'Ah Seng Builders',
            'phone' => '012-3456789',
            'lhdn_tin' => 'C2584910999',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 15000.00,
            'current_debt' => 4321.50,
            'loyalty_points' => 340,
            'status' => 'ACTIVE',
        ]);

        $response = $this->postJson(route('portal.check-points'), [
            'phone' => '0123456789',
            'trade_code' => $customer->trade_code,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'found' => true,
                'customer_name' => 'Ah Seng Builders',
                'trade_code' => $customer->trade_code,
                'loyalty_points' => 340,
                'redeemable_blocks' => 3,
                'redeemable_rm' => '30.00',
                'remainder_points' => 40,
                'points_to_next_block' => 60,
                'spend_to_next_block_rm' => 600,
            ]);

        $rawBody = (string) $response->getContent();
        $this->assertStringNotContainsString('C2584910999', $rawBody);
        $this->assertStringNotContainsString('4321.50', $rawBody);
        $this->assertStringNotContainsString('15000', $rawBody);

        // Wrong phone must be rejected
        $this->postJson(route('portal.check-points'), [
            'phone' => '019-0000000',
            'trade_code' => $customer->trade_code,
        ])->assertStatus(404)->assertJson(['found' => false]);
    }

    public function test_loyalty_lookup_rejects_default_walk_in_customer(): void
    {
        $walkIn = Customer::create([
            'name' => 'Walk-In Customer',
            'phone' => '000-0000000',
            'lhdn_tin' => 'EI00000000010',
            'customer_type' => 'WALK_IN',
            'loyalty_points' => 500,
            'status' => 'ACTIVE',
        ]);

        $this->postJson(route('portal.check-points'), [
            'phone' => '000-0000000',
            'trade_code' => 'CON-'.str_pad((string) $walkIn->id, 3, '0', STR_PAD_LEFT),
        ])->assertStatus(404)->assertJson(['found' => false]);
    }
}
