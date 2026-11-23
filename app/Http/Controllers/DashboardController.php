<?php

namespace App\Http\Controllers;

use App\Models\FailedLoginAttempt;
use App\Models\Product;
use App\Models\User;
use App\Models\UserLoginLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stats = null;
        $cashier = null;

        // Owner-only numbers: a Cashier never receives them.
        if ($request->user()->isOwner()) {
            $stats = [
                'activeStaff' => User::active()->count(),
                'inactiveStaff' => User::where('status', User::STATUS_INACTIVE)->count(),
                'loginsToday' => UserLoginLog::whereDate('login_at', today())->count(),
                'failedToday' => FailedLoginAttempt::whereDate('attempted_at', today())->count(),
                'week' => $this->loginsThisWeek(),
            ];
        }

        // Cashier view: their own latest login plus a read-only low-stock heads-up.
        // The cost price is never selected, same rule as the Cashier product list.
        if ($stats === null) {
            $cashier = [
                'lastLogin' => $request->user()->loginLogs()->latest('login_at')->latest('id')->first(),
                'lowStock' => Product::query()
                    ->select(['id', 'sku', 'name', 'unit_type', 'stock_quantity', 'low_stock_threshold'])
                    ->active()
                    ->lowStock()
                    ->orderBy('stock_quantity')
                    ->limit(5)
                    ->get(),
                'lowStockCount' => Product::active()->lowStock()->count(),
            ];
        }

        return view('dashboard', ['stats' => $stats, 'cashier' => $cashier]);
    }

    /**
     * Successful logins for each day of the current week, Monday to Sunday.
     *
     * @return array{days: list<array{label: string, count: int, isToday: bool}>, max: int}
     */
    private function loginsThisWeek(): array
    {
        $monday = now()->startOfWeek();

        $perDay = UserLoginLog::whereBetween('login_at', [$monday, $monday->copy()->endOfWeek()])
            ->get(['login_at'])
            ->countBy(fn (UserLoginLog $log) => $log->login_at->toDateString());

        $days = collect(range(0, 6))->map(function (int $offset) use ($monday, $perDay) {
            $day = $monday->copy()->addDays($offset);

            return [
                'label' => $day->format('D'),
                'count' => (int) ($perDay[$day->toDateString()] ?? 0),
                'isToday' => $day->isToday(),
            ];
        })->all();

        return ['days' => $days, 'max' => max(1, ...array_column($days, 'count'))];
    }
}
