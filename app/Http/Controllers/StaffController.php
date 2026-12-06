<?php

namespace App\Http\Controllers;

use App\Models\ConsolidatedBatch;
use App\Models\FailedLoginAttempt;
use App\Models\Order;
use App\Models\ShopExpense;
use App\Models\User;
use App\Models\UserLoginLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    public function index()
    {
        $staff = User::orderBy('status', 'asc')
            ->orderBy('role', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        $activeCount = $staff->where('status', 'ACTIVE')->count();
        $inactiveCount = $staff->where('status', 'INACTIVE')->count();

        return view('staff.index', compact('staff', 'activeCount', 'inactiveCount'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'role' => ['required', 'in:CASHIER,OWNER'],
        ]);

        $user = new User;
        $user->name = $request->name;
        $user->username = $request->username;
        $user->password = Hash::make($request->password);
        $user->role = $request->role;
        $user->status = 'ACTIVE';
        $user->must_change_password = true;
        $user->save();

        return back()->with('success', "Staff account '{$user->username}' created successfully.");
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'role' => ['required', 'in:CASHIER,OWNER'],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
        ]);

        if ((int) $user->id === Auth::id() && $validated['role'] !== 'OWNER') {
            $message = 'You cannot demote your own active Owner account.';

            return back()->withErrors(['error' => $message])->with('error', $message);
        }

        if ($user->role === 'OWNER' && $user->status === 'ACTIVE' && $validated['role'] !== 'OWNER') {
            $activeOwnerCount = User::where('role', 'OWNER')->where('status', 'ACTIVE')->count();
            if ($activeOwnerCount <= 1) {
                $message = 'Cannot demote the last active Owner account.';

                return back()->withErrors(['error' => $message])->with('error', $message);
            }
        }

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->role = $validated['role'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            $user->must_change_password = ((int) $user->id !== Auth::id());
        }

        $user->save();

        return back()->with('success', "Staff account '{$user->username}' updated successfully.");
    }

    public function toggleStatus(User $user)
    {
        if ((int) $user->id === Auth::id()) {
            $message = 'You cannot deactivate or toggle your own active account.';

            return back()->withErrors(['error' => $message])->with('error', $message);
        }

        $nextStatus = $user->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';

        if ($nextStatus === 'INACTIVE' && $user->role === 'OWNER') {
            $activeOwnerCount = User::where('role', 'OWNER')->where('status', 'ACTIVE')->count();
            if ($activeOwnerCount <= 1) {
                $message = 'Cannot deactivate the last active Owner account.';

                return back()->withErrors(['error' => $message])->with('error', $message);
            }
        }

        $user->update(['status' => $nextStatus]);

        $actionLabel = $nextStatus === 'ACTIVE' ? 'reactivated' : 'deactivated';

        return back()->with('success', "Staff account '{$user->username}' {$actionLabel}.");
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own active account.');
        }

        if ($user->role === 'OWNER' && $user->status === 'ACTIVE') {
            $activeOwnerCount = User::where('role', 'OWNER')->where('status', 'ACTIVE')->count();
            if ($activeOwnerCount <= 1) {
                return back()->with('error', 'Cannot delete the last active Owner account.');
            }
        }

        if (Order::where('user_id', $user->id)->exists()) {
            return back()->with(
                'error',
                'Cannot permanently delete this staff member because they have recorded orders/e-Invoices required for LHDN audit retention. Use Deactivate instead.'
            );
        }

        if (ShopExpense::where('recorded_by', $user->id)->exists()) {
            return back()->with(
                'error',
                'Cannot permanently delete this staff member because they have recorded shop expenses required for financial audit retention. Use Deactivate instead.'
            );
        }

        DB::transaction(function () use ($user): void {
            UserLoginLog::where('user_id', $user->id)->delete();
            FailedLoginAttempt::where('user_id', $user->id)->update(['user_id' => null]);
            ConsolidatedBatch::where('submitted_by', $user->id)->update(['submitted_by' => null]);
            $user->delete();
        });

        return back()->with('success', 'Staff account permanently deleted.');
    }

    public function auditReport(Request $request)
    {
        $validated = $request->validate([
            'tab' => ['nullable', 'in:logins,failed'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'reason' => ['nullable', Rule::in(FailedLoginAttempt::REASONS)],
        ]);

        $activeTab = ($validated['tab'] ?? 'logins') === 'failed' ? 'failed' : 'logins';

        $query = UserLoginLog::with('user')->orderBy('login_at', 'desc');

        if (! empty($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }

        if (! empty($validated['date_from'])) {
            $query->whereDate('login_at', '>=', $validated['date_from']);
        }

        if (! empty($validated['date_to'])) {
            $query->whereDate('login_at', '<=', $validated['date_to']);
        }

        if (! empty($validated['ip_address'])) {
            $ip = trim($validated['ip_address']);
            $query->where('ip_address', 'like', "%{$ip}%");
        }

        $logs = $query->get();

        $failedQuery = FailedLoginAttempt::with('user')
            ->orderBy('attempted_at', 'desc')
            ->orderBy('id', 'desc');

        if (! empty($validated['reason'])) {
            $failedQuery->where('reason', $validated['reason']);
        }

        if (! empty($validated['date_from'])) {
            $failedQuery->whereDate('attempted_at', '>=', $validated['date_from']);
        }

        if (! empty($validated['date_to'])) {
            $failedQuery->whereDate('attempted_at', '<=', $validated['date_to']);
        }

        if (! empty($validated['ip_address'])) {
            $ip = trim($validated['ip_address']);
            $failedQuery->where('ip_address', 'like', "%{$ip}%");
        }

        $failedAttempts = $failedQuery->get();

        if ($request->query('export') === 'csv') {
            if ($activeTab === 'failed') {
                $filename = 'Staff_Failed_Login_Audit_'.now()->format('Y_m_d_His').'.csv';

                return response()->stream(function () use ($failedAttempts): void {
                    $handle = fopen('php://output', 'w');
                    fwrite($handle, "\xEF\xBB\xBF");
                    fputcsv($handle, [
                        'Attempt ID',
                        'Username Entered',
                        'Matched Staff',
                        'Reason',
                        'IP Address',
                        'Attempt Timestamp',
                        'Browser',
                        'Operating System',
                        'User Agent',
                    ]);

                    foreach ($failedAttempts as $attempt) {
                        fputcsv($handle, array_map($this->csvSafe(...), [
                            $attempt->id,
                            $attempt->username,
                            $attempt->user->name ?? '-',
                            $attempt->reason_label,
                            $attempt->ip_address ?? '-',
                            $attempt->attempted_at ? $attempt->attempted_at->format('Y-m-d H:i:s') : '-',
                            $attempt->browser,
                            $attempt->platform,
                            $attempt->user_agent ?? '-',
                        ]));
                    }

                    fclose($handle);
                }, 200, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                ]);
            }

            $filename = 'Staff_Security_Login_Audit_'.now()->format('Y_m_d_His').'.csv';

            return response()->stream(function () use ($logs): void {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [
                    'Log ID',
                    'Staff Name',
                    'Username',
                    'Role',
                    'Account Status',
                    'IP Address',
                    'Login Timestamp',
                    'Browser',
                    'Operating System',
                    'User Agent',
                ]);

                foreach ($logs as $log) {
                    fputcsv($handle, array_map($this->csvSafe(...), [
                        $log->id,
                        $log->user->name ?? 'Deleted User',
                        $log->user->username ?? '-',
                        $log->user->role ?? '-',
                        $log->user->status ?? '-',
                        $log->ip_address ?? '-',
                        $log->login_at ? $log->login_at->format('Y-m-d H:i:s') : '-',
                        $log->browser,
                        $log->platform,
                        $log->user_agent ?? '-',
                    ]));
                }

                fclose($handle);
            }, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $totalLogins = $logs->count();
        $uniqueActiveUsers = $logs->pluck('user_id')->unique()->count();
        $activeStaffCount = User::where('status', 'ACTIVE')->count();
        $inactiveStaffCount = User::where('status', 'INACTIVE')->count();

        $perUserFrequency = $logs
            ->groupBy('user_id')
            ->map(function ($group): array {
                $first = $group->first();

                return [
                    'user' => $first->user,
                    'login_count' => $group->count(),
                    'last_login_at' => $group->max('login_at'),
                    'last_ip' => $first->ip_address,
                ];
            })
            ->sortByDesc('login_count')
            ->values();

        $staffList = User::orderBy('name', 'asc')->get();

        return view('staff.audit', [
            'activeTab' => $activeTab,
            'logs' => $logs,
            'failedAttempts' => $failedAttempts,
            'failedAttemptsCount' => $failedAttempts->count(),
            'failedReasons' => FailedLoginAttempt::REASONS,
            'staffList' => $staffList,
            'totalLogins' => $totalLogins,
            'uniqueActiveUsers' => $uniqueActiveUsers,
            'activeStaffCount' => $activeStaffCount,
            'inactiveStaffCount' => $inactiveStaffCount,
            'perUserFrequency' => $perUserFrequency,
            'filters' => [
                'user_id' => $validated['user_id'] ?? '',
                'date_from' => $validated['date_from'] ?? '',
                'date_to' => $validated['date_to'] ?? '',
                'ip_address' => $validated['ip_address'] ?? '',
                'reason' => $validated['reason'] ?? '',
            ],
        ]);
    }

    /**
     * Neutralize CSV spreadsheet formula injection (=, +, -, @, tab, CR).
     */
    private function csvSafe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
