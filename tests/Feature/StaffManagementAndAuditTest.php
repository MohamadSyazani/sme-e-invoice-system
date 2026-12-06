<?php

namespace Tests\Feature;

use App\Models\FailedLoginAttempt;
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

    public function test_owner_can_create_edit_toggle_status_and_safely_delete_or_retain_staff(): void
    {
        $owner = User::factory()->owner()->create(['username' => 'main_owner']);
        $cashier = User::factory()->create([
            'name' => 'Ali Cashier',
            'username' => 'ali_cashier',
            'password' => Hash::make('oldpass123'),
            'role' => 'CASHIER',
            'status' => 'ACTIVE',
        ]);

        // Creating a new clean staff account flashes success
        $this->actingAs($owner)
            ->from(route('staff.index'))
            ->post(route('staff.store'), [
                'name' => 'Clean Cashier',
                'username' => 'clean_cashier',
                'password' => 'CleanPass123',
                'role' => 'CASHIER',
            ])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('success', "Staff account 'clean_cashier' created successfully.");

        $cleanCashier = User::where('username', 'clean_cashier')->firstOrFail();

        UserLoginLog::create([
            'user_id' => $cleanCashier->id,
            'login_at' => now(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Chrome',
        ]);
        FailedLoginAttempt::create([
            'username' => 'clean_cashier',
            'user_id' => $cleanCashier->id,
            'reason' => FailedLoginAttempt::REASON_WRONG_PASSWORD,
            'ip_address' => '127.0.0.1',
            'attempted_at' => now(),
        ]);

        // Give $cashier an order so permanent deletion must be blocked for LHDN audit retention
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

        // Toggle status to INACTIVE and back to ACTIVE with clear flash messages
        $this->actingAs($owner)
            ->patch(route('staff.toggle-status', $cashier->id))
            ->assertRedirect()
            ->assertSessionHas('success', "Staff account 'ali_senior' deactivated.");
        $this->assertSame('INACTIVE', $cashier->fresh()->status);

        $this->actingAs($owner)
            ->patch(route('staff.toggle-status', $cashier->id))
            ->assertRedirect()
            ->assertSessionHas('success', "Staff account 'ali_senior' reactivated.");
        $this->assertSame('ACTIVE', $cashier->fresh()->status);

        // Deleting staff with linked orders is blocked and preserves the account
        $this->actingAs($owner)
            ->delete(route('staff.destroy', $cashier->id))
            ->assertRedirect()
            ->assertSessionHas(
                'error',
                'Cannot permanently delete this staff member because they have recorded orders/e-Invoices required for LHDN audit retention. Use Deactivate instead.'
            );

        $this->assertDatabaseHas('users', [
            'id' => $cashier->id,
            'status' => 'ACTIVE',
        ]);

        // Deleting staff with zero orders permanently removes the row from users
        $this->actingAs($owner)
            ->delete(route('staff.destroy', $cleanCashier->id))
            ->assertRedirect()
            ->assertSessionHas('success', 'Staff account permanently deleted.');

        $this->assertDatabaseMissing('users', ['id' => $cleanCashier->id]);

        // Owner cannot demote, deactivate, or delete own account
        $this->actingAs($owner)
            ->put(route('staff.update', $owner->id), [
                'name' => $owner->name,
                'username' => $owner->username,
                'role' => 'CASHIER',
            ])
            ->assertSessionHasErrors('error')
            ->assertSessionHas('error');

        $this->actingAs($owner)
            ->patch(route('staff.toggle-status', $owner->id))
            ->assertSessionHasErrors('error')
            ->assertSessionHas('error');

        $this->actingAs($owner)
            ->delete(route('staff.destroy', $owner->id))
            ->assertSessionHas('error', 'You cannot delete your own active account.');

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
