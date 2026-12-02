<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use App\Services\MalaysianTaxIdValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTaxValidationAndCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_malaysian_tax_id_validator_validates_tin_brn_nric_postcode_and_state(): void
    {
        $validator = app(MalaysianTaxIdValidator::class);

        $this->assertTrue($validator->isValidTin('c2584910200'));
        $this->assertTrue($validator->isValidTin('IG12345678901'));
        $this->assertTrue($validator->isValidTin('EI00000000010'));
        $this->assertFalse($validator->isValidTin('ZZ12345'));

        $this->assertTrue($validator->isValidIdValue('BRN', '202401012345'));
        $this->assertFalse($validator->isValidIdValue('BRN', '202401'));

        $this->assertTrue($validator->isValidIdValue('NRIC', '950101-05-1234'));
        $this->assertSame('950101051234', $validator->normalizeIdValue('NRIC', '950101-05-1234'));
        $this->assertFalse($validator->isValidIdValue('NRIC', '95010105'));

        $this->assertTrue($validator->isValidPostcode('70450'));
        $this->assertFalse($validator->isValidPostcode('7045'));
        $this->assertTrue($validator->isValidStateCode('17'));
        $this->assertFalse($validator->isValidStateCode('99'));
    }

    public function test_cashier_and_owner_can_create_and_edit_customers_with_tax_validation(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        // Reject malformed TIN, NRIC, and postcode
        $this->actingAs($cashier)
            ->from(route('customers.index'))
            ->post(route('customers.store'), [
                'name' => 'Bad Tax Buyer',
                'phone' => '019-9998888',
                'customer_type' => 'CONTRACTOR',
                'credit_limit' => 5000,
                'lhdn_tin' => 'BAD_TIN',
                'id_type' => 'NRIC',
                'id_value' => '1234',
                'postcode' => '704',
                'state_code' => '99',
            ])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHasErrors(['lhdn_tin', 'id_value', 'postcode', 'state_code']);

        // Cashier creates valid tax-ready contractor
        $this->actingAs($cashier)
            ->post(route('customers.store'), [
                'name' => 'Pembinaan Teguh Sdn Bhd',
                'phone' => '012-8887766',
                'email' => 'tax@teguh.my',
                'customer_type' => 'CONTRACTOR',
                'credit_limit' => 10000,
                'lhdn_tin' => 'c2584910200',
                'id_type' => 'BRN',
                'id_value' => '202301001122',
                'sst_reg_no' => 'W10-2401-00012345',
                'address_line' => 'Lot 88, Jalan Perusahaan',
                'postcode' => '70450',
                'city' => 'Seremban',
                'state_code' => '05',
            ])
            ->assertRedirect(route('customers.index'));

        $customer = Customer::where('phone', '012-8887766')->firstOrFail();
        $this->assertSame('C2584910200', $customer->lhdn_tin);
        $this->assertTrue($customer->isTaxReady());

        // Cashier edits customer NRIC with dashes -> normalized
        $this->actingAs($cashier)
            ->put(route('customers.update', $customer->id), [
                'name' => 'Pembinaan Teguh Enterprise',
                'phone' => '012-8887766',
                'customer_type' => 'CONTRACTOR',
                'credit_limit' => 12000,
                'lhdn_tin' => 'ig1234567890',
                'id_type' => 'NRIC',
                'id_value' => '880202-05-5544',
                'address_line' => 'Lot 88, Jalan Perusahaan',
                'postcode' => '70450',
                'city' => 'Seremban',
                'state_code' => '05',
            ])
            ->assertRedirect(route('customers.index'));

        $customer->refresh();
        $this->assertSame('Pembinaan Teguh Enterprise', $customer->name);
        $this->assertSame('IG1234567890', $customer->lhdn_tin);
        $this->assertSame('880202055544', $customer->id_value);

        // Owner-only endpoints remain protected from Cashier
        $this->actingAs($cashier)->getJson(route('customers.report'))->assertStatus(403);
        $this->actingAs($cashier)->postJson(route('customers.archive', $customer->id))->assertStatus(403);
        $this->actingAs($cashier)->postJson(route('customers.restore', $customer->id))->assertStatus(403);
        $this->actingAs($cashier)->postJson(route('customers.repay', $customer->id), ['repayment_amount' => 10])->assertStatus(403);
    }

    public function test_archive_blocks_default_walk_in_and_debtors_and_allows_clean_restore(): void
    {
        $owner = User::factory()->owner()->create();

        $walkIn = Customer::create([
            'name' => 'Walk-In Customer',
            'phone' => '000-0000000',
            'lhdn_tin' => 'EI00000000010',
            'customer_type' => 'WALK_IN',
            'credit_limit' => 0.00,
            'current_debt' => 0.00,
            'loyalty_points' => 0,
            'status' => 'ACTIVE',
        ]);

        $debtor = Customer::create([
            'name' => 'Hutang Contractor',
            'phone' => '013-1112222',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 5000.00,
            'current_debt' => 1200.00,
            'loyalty_points' => 50,
            'status' => 'ACTIVE',
        ]);

        $cleanBuyer = Customer::create([
            'name' => 'Clean Buyer',
            'phone' => '013-3334444',
            'customer_type' => 'WALK_IN',
            'credit_limit' => 0.00,
            'current_debt' => 0.00,
            'loyalty_points' => 0,
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($owner)
            ->post(route('customers.archive', $walkIn->id))
            ->assertSessionHasErrors('error');
        $this->assertSame('ACTIVE', $walkIn->fresh()->status);

        $this->actingAs($owner)
            ->post(route('customers.archive', $debtor->id))
            ->assertSessionHasErrors('error');
        $this->assertSame('ACTIVE', $debtor->fresh()->status);

        $this->actingAs($owner)
            ->post(route('customers.archive', $cleanBuyer->id))
            ->assertRedirect(route('customers.index'));
        $this->assertSame('ARCHIVED', $cleanBuyer->fresh()->status);

        $this->actingAs($owner)
            ->post(route('customers.restore', $cleanBuyer->id))
            ->assertRedirect(route('customers.index', ['status' => 'active']));
        $this->assertSame('ACTIVE', $cleanBuyer->fresh()->status);
    }

    public function test_customer_compliance_report_computes_credit_tax_readiness_and_loyalty_liability(): void
    {
        $owner = User::factory()->owner()->create();

        // Tax-ready high-risk contractor (85% utilization, 250 pts => RM 20 redeemable)
        Customer::create([
            'name' => 'Mega Bina Sdn Bhd',
            'phone' => '012-1001001',
            'lhdn_tin' => 'C1122334455',
            'id_type' => 'BRN',
            'id_value' => '202001001234',
            'address_line' => '1 Jalan Batu',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 1000.00,
            'current_debt' => 850.00,
            'loyalty_points' => 250,
            'status' => 'ACTIVE',
        ]);

        // Incomplete low-risk contractor (10% utilization, 120 pts => RM 10 redeemable)
        Customer::create([
            'name' => 'Small Works Enterprise',
            'phone' => '012-2002002',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 1000.00,
            'current_debt' => 100.00,
            'loyalty_points' => 120,
            'status' => 'ACTIVE',
        ]);

        // Archived customer must be excluded from active metrics
        Customer::create([
            'name' => 'Archived Buyer',
            'phone' => '012-9999999',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 5000.00,
            'current_debt' => 0.00,
            'loyalty_points' => 900,
            'status' => 'ARCHIVED',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('customers.report'))
            ->assertOk();

        $response->assertViewHas('totalActiveCustomers', 2);
        $response->assertViewHas('totalCreditLimit', 2000.00);
        $response->assertViewHas('totalOutstandingHutang', 950.00);
        $response->assertViewHas('overallUtilizationPct', 47.5);
        $response->assertViewHas('taxReadyCount', 1);
        $response->assertViewHas('taxIncompleteCount', 1);
        $response->assertViewHas('taxReadinessPct', 50.0);
        $response->assertViewHas('totalLoyaltyPoints', 370);
        $response->assertViewHas('totalLoyaltyLiabilityRm', 30.00);

        $csvResponse = $this->actingAs($owner)
            ->get(route('customers.report', ['export' => 'csv']))
            ->assertOk();

        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('Mega Bina Sdn Bhd', $csv);
        $this->assertStringContainsString('Small Works Enterprise', $csv);
        $this->assertStringNotContainsString('Archived Buyer', $csv);
    }

    public function test_customer_trade_code_accessor_and_trade_pass_qr_modal_render(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        $walkIn = Customer::create([
            'name' => 'Walk-In Customer',
            'phone' => '000-0000000',
            'lhdn_tin' => 'EI00000000010',
            'customer_type' => 'WALK_IN',
            'credit_limit' => 0.00,
            'current_debt' => 0.00,
            'loyalty_points' => 0,
            'status' => 'ACTIVE',
        ]);

        $contractor = Customer::create([
            'name' => 'Binaan Kilat Sdn Bhd',
            'phone' => '012-9876543',
            'lhdn_tin' => 'C2584910200',
            'id_type' => 'BRN',
            'id_value' => '202401012345',
            'address_line' => '12 Jalan Industri',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'customer_type' => 'CONTRACTOR',
            'credit_limit' => 8000.00,
            'current_debt' => 0.00,
            'loyalty_points' => 0,
            'status' => 'ACTIVE',
        ]);

        $this->assertNull($walkIn->trade_code);
        $expectedTradeCode = 'CON-'.str_pad((string) $contractor->id, 3, '0', STR_PAD_LEFT);
        $this->assertSame($expectedTradeCode, $contractor->trade_code);

        $this->actingAs($cashier)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee($expectedTradeCode)
            ->assertSee('Trade Pass')
            ->assertSee('tradePassModal', false)
            ->assertSee('data:image/svg+xml;base64,', false);
    }
}
