<?php

namespace Tests\Feature\Module1;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_sees_their_latest_login_and_low_stock_without_cost_prices(): void
    {
        $cashier = User::factory()->cashier()->create();
        $cashier->loginLogs()->create(['login_at' => now()->setTime(8, 47), 'ip_address' => '127.0.0.1', 'user_agent' => 'test']);

        Product::factory()->create([
            'name' => 'Cat Dinding Putih', 'stock_quantity' => 3, 'low_stock_threshold' => 10,
            'supplier_cost_price' => 123.45, 'status' => 'ACTIVE',
        ]);
        Product::factory()->create([
            'name' => 'Plenty Of Nails', 'stock_quantity' => 500, 'low_stock_threshold' => 10, 'status' => 'ACTIVE',
        ]);

        $this->actingAs($cashier)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your latest login')
            ->assertSee('08:47 AM')
            ->assertSee('Cat Dinding Putih')
            ->assertSee('Only 3 left')
            ->assertDontSee('Plenty Of Nails')
            ->assertDontSee('123.45')
            ->assertDontSee('Active staff')
            ->assertDontSee(route('staff.index'));
    }

    public function test_cashier_dashboard_handles_no_logins_and_no_low_stock(): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('No login recorded yet.')
            ->assertSee('All products are well stocked.');
    }

    public function test_archived_products_are_not_listed_as_low_stock(): void
    {
        Product::factory()->create(['name' => 'Old Archived Item', 'stock_quantity' => 0, 'low_stock_threshold' => 5, 'status' => 'ARCHIVED']);

        $this->actingAs(User::factory()->cashier()->create())
            ->get(route('dashboard'))
            ->assertDontSee('Old Archived Item');
    }
}
