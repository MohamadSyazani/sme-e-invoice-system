<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Models\UserLoginLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffManagementAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_owner_can_edit_toggle_status_and_soft_deactivate_staff_with_orders(): void
    {
        $owner = User::factory()->owner()->create(['username' => 'main_owner']);
        $cashier = User::factory()->create([
            'name' => 'Ali Cashier',
            'username' => 'ali_cashier',
            'password' => Hash::make('oldpass123'),
            'role' => 'CASHIER',
            'status' => 'ACTIVE',
        ]);

        // Give cashier an order so hard-delete would have failed FK constraints
        Order::create([
            'user_id' => $cashier->id,
            'customer_id' => null,
            'total_amount' => 50.00,
            'payment_method' => 'CASH',
            'payment_status' => 'PAID',
            'delivery_type' => 'COUNTER_PICKUP',
            'invoice_type' => 'STANDARD_RECEIPT',
            'lhdn_status' => 'PENDING_CONSOLIDATION',
        ]);

        // Edit staff details + password
        $this->actingAs($owner)
            ->from(route('staff.index'))
            ->put(route('staff.update', $cashier->id), [
                'name' => 'Ali Senior Cashier',
                'username' => 'ali_senior',
                'role' => 'CASHIER',
                'password' => 'newpass123',
            ])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('success');

        $cashier->refresh();
        $this->assertSame('Ali Senior Cashier', $cashier->name);
        $this->assertSame('ali_senior', $cashier->username);
        $this->assertTrue(Hash::check('newpass123', $cashier->password));

        // Toggle status to INACTIVE and back to ACTIVE
        $this->actingAs($owner)
            ->patch(route('staff.toggle-status', $cashier->id))
            ->assertRedirect();
        $this->assertSame('INACTIVE', $cashier->fresh()->status);

        $this->actingAs($owner)
            ->patch(route('staff.toggle-status', $cashier->id))
            ->assertRedirect();
        $this->assertSame('ACTIVE', $cashier->fresh()->status);

        // Soft-deactivate via DELETE /staff/{id} succeeds even with historical orders
        $this->actingAs($owner)
            ->delete(route('staff.destroy', $cashier->id))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $cashier->id,
            'status' => 'INACTIVE',
        ]);

        // Owner cannot demote or deactivate own account
        $this->actingAs($owner)
            ->put(route('staff.update', $owner->id), [
                'name' => $owner->name,
                'username' => $owner->username,
                'role' => 'CASHIER',
            ])
            ->assertSessionHasErrors('error');

        $this->actingAs($owner)
            ->patch(route('staff.toggle-status', $owner->id))
            ->assertSessionHasErrors('error');

        $this->assertSame('OWNER', $owner->fresh()->role);
        $this->assertSame('ACTIVE', $owner->fresh()->status);
    }

    public function test_security_audit_report_filters_kpis_and_csv_export(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Owner Audit', 'username' => 'owner_audit']);
        $cashier = User::factory()->create(['name' => 'Cashier Audit', 'username' => 'cashier_audit', 'status' => 'INACTIVE']);

        UserLoginLog::create([
            'user_id' => $owner->id,
            'login_at' => '2026-11-15 09:00:00',
            'ip_address' => '10.0.0.10',
            'user_agent' => 'Chrome',
        ]);
        UserLoginLog::create([
            'user_id' => $owner->id,
            'login_at' => '2026-11-16 10:00:00',
            'ip_address' => '10.0.0.10',
            'user_agent' => 'Chrome',
        ]);
        UserLoginLog::create([
            'user_id' => $cashier->id,
            'login_at' => '2026-11-16 11:00:00',
            'ip_address' => '192.168.1.55',
            'user_agent' => 'Firefox',
        ]);

        // Unfiltered report KPIs
        $response = $this->actingAs($owner)
            ->get(route('staff.audit'))
            ->assertOk();

        $response->assertViewHas('totalLogins', 3);
        $response->assertViewHas('uniqueActiveUsers', 2);
        $response->assertViewHas('activeStaffCount', 1);
        $response->assertViewHas('inactiveStaffCount', 1);

        // Filtered by user_id and IP
        $filtered = $this->actingAs($owner)
            ->get(route('staff.audit', [
                'user_id' => $owner->id,
                'date_from' => '2026-11-16',
                'ip_address' => '10.0.0.10',
            ]))
            ->assertOk();

        $filtered->assertViewHas('totalLogins', 1);
        $filtered->assertViewHas('uniqueActiveUsers', 1);

        // CSV Export
        $csvResponse = $this->actingAs($owner)
            ->get(route('staff.audit', ['export' => 'csv']))
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('owner_audit', $csvContent);
        $this->assertStringContainsString('cashier_audit', $csvContent);
    }
}
