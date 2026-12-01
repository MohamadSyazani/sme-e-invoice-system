<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserLoginLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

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
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:100|unique:users,username',
            'password' => 'required|string|min:6',
            'role' => 'required|in:CASHIER,OWNER',
        ]);

        $user = new User;
        $user->name = $request->name;
        $user->username = $request->username;
        $user->password = Hash::make($request->password);
        $user->role = $request->role;
        $user->status = 'ACTIVE';
        $user->save();

        return back()->with('success', "Staff account '{$user->username}' created successfully.");
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'role' => ['required', 'in:CASHIER,OWNER'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ((int) $user->id === Auth::id() && $validated['role'] !== 'OWNER') {
            return back()->withErrors(['error' => 'You cannot demote your own active Owner account.']);
        }

        if ($user->role === 'OWNER' && $user->status === 'ACTIVE' && $validated['role'] !== 'OWNER') {
            $activeOwnerCount = User::where('role', 'OWNER')->where('status', 'ACTIVE')->count();
            if ($activeOwnerCount <= 1) {
                return back()->withErrors(['error' => 'Cannot demote the last active Owner account.']);
            }
        }

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->role = $validated['role'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with('success', "Staff account '{$user->username}' updated successfully.");
    }

    public function toggleStatus(User $user)
    {
        if ((int) $user->id === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot deactivate or toggle your own active account.']);
        }

        $nextStatus = $user->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';

        if ($nextStatus === 'INACTIVE' && $user->role === 'OWNER') {
            $activeOwnerCount = User::where('role', 'OWNER')->where('status', 'ACTIVE')->count();
            if ($activeOwnerCount <= 1) {
                return back()->withErrors(['error' => 'Cannot deactivate the last active Owner account.']);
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
            return back()->withErrors(['error' => 'You cannot deactivate your own active account.']);
        }

        if ($user->role === 'OWNER' && $user->status === 'ACTIVE') {
            $activeOwnerCount = User::where('role', 'OWNER')->where('status', 'ACTIVE')->count();
            if ($activeOwnerCount <= 1) {
                return back()->withErrors(['error' => 'Cannot deactivate the last active Owner account.']);
            }
        }

        $user->update(['status' => 'INACTIVE']);

        return back()->with('success', "Staff account '{$user->username}' deactivated.");
    }

    public function auditReport(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'ip_address' => ['nullable', 'string', 'max:45'],
        ]);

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

        if ($request->query('export') === 'csv') {
            $filename = 'Staff_Security_Login_Audit_'.now()->format('Y_m_d_His').'.csv';

            return response()->stream(function () use ($logs): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'Log ID',
                    'Staff Name',
                    'Username',
                    'Role',
                    'Account Status',
                    'IP Address',
                    'Login Timestamp',
                    'User Agent',
                ]);

                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->id,
                        $log->user->name ?? 'Deleted User',
                        $log->user->username ?? '-',
                        $log->user->role ?? '-',
                        $log->user->status ?? '-',
                        $log->ip_address ?? '-',
                        $log->login_at ? $log->login_at->format('Y-m-d H:i:s') : '-',
                        $log->user_agent ?? '-',
                    ]);
                }

                fclose($handle);
            }, 200, [
                'Content-Type' => 'text/csv',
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
            'logs' => $logs,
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
            ],
        ]);
    }
}
