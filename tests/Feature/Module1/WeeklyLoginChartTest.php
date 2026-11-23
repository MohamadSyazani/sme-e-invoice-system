<?php

namespace Tests\Feature\Module1;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WeeklyLoginChartTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function loginAt(User $user, string $when): void
    {
        $user->loginLogs()->create(['login_at' => $when, 'ip_address' => '127.0.0.1', 'user_agent' => 'test']);
    }

    public function test_owner_sees_logins_for_each_day_monday_to_sunday(): void
    {
        Carbon::setTestNow('2026-11-21 10:00:00'); // a Saturday

        $owner = User::factory()->owner()->create();

        $this->loginAt($owner, '2026-11-16 09:00:00'); // Monday
        $this->loginAt($owner, '2026-11-16 15:30:00'); // Monday
        $this->loginAt($owner, '2026-11-18 08:00:00'); // Wednesday
        $this->loginAt($owner, '2026-11-21 09:00:00'); // Saturday (today)
        $this->loginAt($owner, '2026-11-15 22:00:00'); // previous Sunday: not in this week
        $this->loginAt($owner, '2026-11-23 08:00:00'); // next Monday: not in this week

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Logins this week')
            ->assertSeeInOrder(['data-day="Mon"', 'data-day="Tue"', 'data-day="Wed"', 'data-day="Thu"', 'data-day="Fri"', 'data-day="Sat"', 'data-day="Sun"'], false)
            ->assertSee('data-day="Mon" data-count="2"', false)
            ->assertSee('data-day="Tue" data-count="0"', false)
            ->assertSee('data-day="Wed" data-count="1"', false)
            ->assertSee('data-day="Sat" data-count="1"', false)
            ->assertSee('data-day="Sun" data-count="0"', false)
            ->assertSee('week-label today">Sat', false)
            ->assertDontSee('Recent logins');
    }

    public function test_chart_renders_with_no_logins_at_all(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-day="Mon"', false);
    }

    public function test_a_cashier_never_receives_the_chart(): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->get(route('dashboard'))
            ->assertDontSee('Logins this week')
            ->assertDontSee('week-chart');
    }

    public function test_product_list_shows_green_yellow_and_red_stock_bars(): void
    {
        Product::factory()->create(['name' => 'Plenty Nails', 'stock_quantity' => 500, 'low_stock_threshold' => 10, 'status' => 'ACTIVE']);
        Product::factory()->create(['name' => 'Low Paint', 'stock_quantity' => 6, 'low_stock_threshold' => 10, 'status' => 'ACTIVE']);
        Product::factory()->create(['name' => 'Empty Bulb', 'stock_quantity' => 0, 'low_stock_threshold' => 10, 'status' => 'ACTIVE']);

        foreach ([User::factory()->owner()->create(), User::factory()->cashier()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('products.index'))
                ->assertOk()
                ->assertSee('class="stock-bar ok"', false)
                ->assertSee('class="stock-bar low"', false)
                ->assertSee('class="stock-bar out"', false);
        }
    }
}
