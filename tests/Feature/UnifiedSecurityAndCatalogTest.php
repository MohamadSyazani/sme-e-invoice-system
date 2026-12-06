<?php

namespace Tests\Feature;

use App\Models\FailedLoginAttempt;
use App\Models\Product;
use App\Models\User;
use App\Models\UserLoginLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UnifiedSecurityAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_ensure_user_is_active_logs_out_deactivated_user_mid_session(): void
    {
        $cashier = User::factory()->create([
            'username' => 'session_cashier',
            'password' => Hash::make('Cashier123'),
            'role' => 'CASHIER',
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($cashier)
            ->get(route('pos'))
            ->assertOk();

        // Owner deactivates the user while their session is active
        $cashier->update(['status' => 'INACTIVE']);

        $this->actingAs($cashier)
            ->get(route('pos'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your account is inactive. Please contact the shop owner.')
            ->assertSessionHasNoErrors();

        $this->assertGuest();

        $followed = $this->actingAs($cashier)
            ->followingRedirects()
            ->get(route('pos'))
            ->assertOk();

        $this->assertSame(
            1,
            substr_count($followed->getContent(), 'Your account is inactive. Please contact the shop owner.')
        );

        // Even if both session('error') and validation $errors contain the same message, render it once
        $duplicateAlertHtml = $this->withSession(['error' => 'Your account is inactive. Please contact the shop owner.'])
            ->withViewErrors(['username' => 'Your account is inactive. Please contact the shop owner.'])
            ->view('auth.login', ['retryAfter' => 0, 'lockedUsername' => null]);

        $this->assertSame(
            1,
            substr_count((string) $duplicateAlertHtml, 'Your account is inactive. Please contact the shop owner.')
        );

        $this->actingAs($cashier)
            ->getJson(route('pos'))
            ->assertStatus(403)
            ->assertJson([
                'status' => 'error',
                'message' => 'Your account is inactive. Please contact the shop owner.',
            ]);
    }

    public function test_failed_logins_lockout_countdown_and_csv_formula_safety(): void
    {
        $owner = User::factory()->owner()->create([
            'name' => '=CMD|calc',
            'username' => 'owner_lock',
            'password' => Hash::make('OwnerPass123'),
        ]);

        $inactive = User::factory()->inactive()->create([
            'username' => 'locked_inactive',
            'password' => Hash::make('Cashier123'),
        ]);

        // Inactive login failure is recorded
        $this->post(route('login.submit'), [
            'username' => 'locked_inactive',
            'password' => 'Cashier123',
        ])->assertSessionHasErrors('username');

        $this->assertDatabaseHas('failed_login_attempts', [
            'username' => 'locked_inactive',
            'user_id' => $inactive->id,
            'reason' => FailedLoginAttempt::REASON_INACTIVE_ACCOUNT,
        ]);

        // 5 failed password attempts trigger 60s per-username lockout countdown
        for ($i = 0; $i < 4; $i++) {
            $this->post(route('login.submit'), [
                'username' => 'owner_lock',
                'password' => 'WrongPass99',
            ])->assertSessionHasErrors('username');
        }

        $lockRedirect = $this->post(route('login.submit'), [
            'username' => 'owner_lock',
            'password' => 'WrongPass99',
        ]);
        $lockRedirect->assertRedirect(route('login'));

        $this->assertSame(5, FailedLoginAttempt::where('username', 'owner_lock')->where('reason', FailedLoginAttempt::REASON_WRONG_PASSWORD)->count());

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('login-lockout-banner', false)
            ->assertSee('lockout-countdown', false);

        // Even with the right password during lockout, user stays blocked
        $this->post(route('login.submit'), [
            'username' => 'owner_lock',
            'password' => 'OwnerPass123',
        ])->assertRedirect(route('login'));
        $this->assertGuest();

        // Login Audit CSV escapes formula-injection prefixes and includes Browser/OS
        UserLoginLog::create([
            'user_id' => $owner->id,
            'login_at' => now(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36',
        ]);

        $this->actingAs($owner)
            ->get(route('staff.audit', ['tab' => 'failed']))
            ->assertOk()
            ->assertSee('Failed Login Attempts')
            ->assertSee('Wrong password');

        $csvResponse = $this->actingAs($owner)
            ->get(route('staff.audit', ['export' => 'csv']))
            ->assertOk();

        $csv = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=CMD|calc", $csv);
        $this->assertStringContainsString('Chrome', $csv);
        $this->assertStringContainsString('Windows', $csv);
    }

    public function test_must_change_password_redirects_to_profile_until_updated_while_default_accounts_are_unblocked(): void
    {
        $owner = User::factory()->owner()->create([
            'username' => 'owner_pwd',
            'password' => Hash::make('OwnerPass123'),
            'must_change_password' => false,
        ]);

        $cashier = User::factory()->create([
            'username' => 'cashier_pwd',
            'password' => Hash::make('OldPass123'),
            'role' => 'CASHIER',
            'status' => 'ACTIVE',
            'must_change_password' => false,
        ]);

        // Default account (must_change_password = false) accesses workspace normally
        $this->actingAs($cashier)->get(route('pos'))->assertOk();

        // Owner resets cashier password -> sets must_change_password = true
        $this->actingAs($owner)
            ->from(route('staff.index'))
            ->put(route('staff.update', $cashier->id), [
                'name' => $cashier->name,
                'username' => $cashier->username,
                'role' => 'CASHIER',
                'password' => 'TempPass123',
            ])
            ->assertRedirect(route('staff.index'));

        $cashier->refresh();
        $this->assertTrue($cashier->must_change_password);

        // Flagged cashier is redirected to /profile from other screens
        $this->actingAs($cashier)
            ->get(route('pos'))
            ->assertRedirect(route('profile.edit'));

        // Weak password without numbers is rejected
        $this->actingAs($cashier)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'TempPass123',
                'password' => 'onlyletters',
                'password_confirmation' => 'onlyletters',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('password');

        // Valid letters + numbers password clears must_change_password, stays on /profile, and unlocks access
        $this->actingAs($cashier)
            ->put(route('profile.password'), [
                'current_password' => 'TempPass123',
                'password' => 'SecureCashier99',
                'password_confirmation' => 'SecureCashier99',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Password updated successfully.');

        $this->assertFalse($cashier->fresh()->must_change_password);
        $this->actingAs($cashier)->get(route('pos'))->assertOk();
    }

    public function test_new_staff_created_via_post_staff_must_change_password_on_first_login(): void
    {
        $owner = User::factory()->owner()->create([
            'username' => 'owner_creator',
            'password' => Hash::make('OwnerPass123'),
            'must_change_password' => false,
        ]);

        $this->actingAs($owner)
            ->from(route('staff.index'))
            ->post(route('staff.store'), [
                'name' => 'Fresh Cashier',
                'username' => 'fresh_cashier',
                'password' => 'InitPass123',
                'role' => 'CASHIER',
            ])
            ->assertRedirect(route('staff.index'));

        $this->actingAs($owner)
            ->from(route('staff.index'))
            ->post(route('staff.store'), [
                'name' => 'Fresh Owner',
                'username' => 'fresh_owner',
                'password' => 'InitOwner123',
                'role' => 'OWNER',
            ])
            ->assertRedirect(route('staff.index'));

        $freshCashier = User::where('username', 'fresh_cashier')->firstOrFail();
        $freshOwner = User::where('username', 'fresh_owner')->firstOrFail();

        $this->assertTrue($freshCashier->must_change_password);
        $this->assertTrue($freshOwner->must_change_password);

        $this->post(route('logout'));

        // New Cashier lands immediately on /profile on first login and is blocked from workspace routes
        $this->post(route('login.submit'), [
            'username' => 'fresh_cashier',
            'password' => 'InitPass123',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning', 'Please choose a new password before you continue.');

        $this->actingAs($freshCashier)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Please choose a new password before you continue.');

        foreach ([
            route('pos'),
            route('dashboard'),
            route('products.index'),
            route('orders.index'),
            route('customers.index'),
        ] as $protectedUrl) {
            $this->actingAs($freshCashier)
                ->get($protectedUrl)
                ->assertRedirect(route('profile.edit'));
        }

        $this->actingAs($freshCashier)
            ->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        // New Owner also lands immediately on /profile on first login and is blocked from admin routes
        $this->post(route('login.submit'), [
            'username' => 'fresh_owner',
            'password' => 'InitOwner123',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning', 'Please choose a new password before you continue.');

        foreach ([
            route('dashboard'),
            route('pos'),
            route('staff.index'),
            route('consolidation.index'),
        ] as $ownerUrl) {
            $this->actingAs($freshOwner)
                ->get($ownerUrl)
                ->assertRedirect(route('profile.edit'));
        }

        $this->post(route('logout'));

        // Accounts created directly via User::create() use DB default false and log in normally
        $directCashier = User::create([
            'name' => 'Direct Cashier',
            'username' => 'direct_cashier',
            'password' => Hash::make('DirectPass123'),
            'role' => 'CASHIER',
            'status' => 'ACTIVE',
        ]);

        $this->assertFalse((bool) $directCashier->fresh()->must_change_password);

        $this->post(route('login.submit'), [
            'username' => 'direct_cashier',
            'password' => 'DirectPass123',
        ])->assertRedirect(route('pos'));
    }

    public function test_cashier_can_view_read_only_catalog_without_cost_prices_and_cannot_mutate(): void
    {
        $cashier = User::factory()->create(['role' => 'CASHIER', 'status' => 'ACTIVE']);

        $active = Product::create([
            'sku' => 'CAT-RO-01',
            'name' => 'Visible PVC Pipe',
            'category' => 'Plumbing',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 13.77,
            'retail_selling_price' => 24.50,
            'stock_quantity' => 30,
            'low_stock_threshold' => 5,
            'status' => 'ACTIVE',
        ]);

        Product::create([
            'sku' => 'CAT-ARC-99',
            'name' => 'Secret Archived SKU',
            'category' => 'Plumbing',
            'unit_type' => 'PIECE',
            'lhdn_class_code' => '022',
            'supplier_cost_price' => 99.99,
            'retail_selling_price' => 149.99,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
            'status' => 'ARCHIVED',
        ]);

        $this->actingAs($cashier)
            ->get(route('pos'))
            ->assertOk()
            ->assertSee('Product Catalog')
            ->assertSee('href="'.route('products.index').'"', false)
            ->assertDontSee('Settings &amp; Staff', false);

        $response = $this->actingAs($cashier)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Hardware Product Catalog (Read-Only)')
            ->assertSee('Visible PVC Pipe')
            ->assertSee('RM 24.50')
            ->assertDontSee('RM 13.77')
            ->assertDontSee('Supplier Cost')
            ->assertDontSee('Floor Lock')
            ->assertDontSee('Valuation &amp; Tax Report', false)
            ->assertDontSee('Add New Hardware SKU')
            ->assertDontSee('GRN Stock-In')
            ->assertDontSee('Secret Archived SKU');

        // Confirm supplier_cost_price was not even loaded onto the Eloquent models
        $loadedProducts = $response->viewData('products');
        $this->assertArrayNotHasKey('supplier_cost_price', $loadedProducts->first()->getAttributes());

        // Owner-only product endpoints remain blocked for Cashiers
        $this->actingAs($cashier)->get(route('products.create'))->assertRedirect(route('pos'));
        $this->actingAs($cashier)->get(route('products.report'))->assertRedirect(route('pos'));
        $this->actingAs($cashier)->get(route('products.edit', $active->id))->assertRedirect(route('pos'));
        $this->actingAs($cashier)->putJson(route('products.update', $active->id), [])->assertStatus(403);
        $this->actingAs($cashier)->postJson(route('products.store'), [])->assertStatus(403);
        $this->actingAs($cashier)->postJson(route('products.restock', $active->id), [])->assertStatus(403);
        $this->actingAs($cashier)->postJson(route('products.archive', $active->id))->assertStatus(403);
    }

    public function test_gemini_vision_rejects_non_hardware_images_and_scan_route_is_throttled(): void
    {
        $owner = User::factory()->owner()->create();
        config(['services.gemini.api_key' => 'test-gemini-key', 'services.http.verify_ssl' => true]);

        $scanRoute = Route::getRoutes()->getByName('products.scan');
        $this->assertNotNull($scanRoute);
        $this->assertContains('throttle:10,1', $scanRoute->gatherMiddleware());

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'is_hardware' => false,
                                'name' => 'Coffee Mug',
                                'category' => 'Kitchen',
                                'sku' => 'MUG-01',
                                'unit_type' => 'PIECE',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->from(route('products.create'))
            ->post(route('products.scan'), [
                'hardware_image' => UploadedFile::fake()->createWithContent('mug.png', $pngBinary),
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHas('error', 'This photo does not look like a hardware product. Please upload a photo of a hardware item or its packaging.')
            ->assertSessionMissing('ai_data');
    }
}
