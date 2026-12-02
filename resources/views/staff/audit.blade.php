@extends('layouts.admin')

@section('content')
@include('partials.module-tabs', ['module' => 'settings'])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 d-print-none">
    <div>
        <h4 class="fw-bold mb-0">Security & Staff Login Audit Report</h4>
        <small class="text-muted">Authentication audit trail across Owner & Cashier terminals</small>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('staff.index') }}" class="btn btn-light border text-secondary fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Staff Accounts
        </a>
        <a href="{{ route('staff.audit', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-light border text-dark fw-semibold">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
        <button type="button" class="btn btn-primary fw-bold" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i> Print Report
        </button>
    </div>
</div>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Matching Login Events</small>
            <h4 class="fw-bold mb-0 mt-1 text-primary">{{ $totalLogins }}</h4>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Unique Staff Logged In</small>
            <h4 class="fw-bold mb-0 mt-1">{{ $uniqueActiveUsers }}</h4>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Active Accounts</small>
            <h4 class="fw-bold mb-0 mt-1 text-success">{{ $activeStaffCount }}</h4>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card p-3 h-100">
            <small class="text-muted fw-semibold">Inactive / Deactivated</small>
            <h4 class="fw-bold mb-0 mt-1 text-danger">{{ $inactiveStaffCount }}</h4>
        </div>
    </div>
</div>

<!-- Filter Card -->
<div class="card p-3 mb-4 d-print-none">
    <form method="GET" action="{{ route('staff.audit') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Staff Member</label>
            <select name="user_id" class="form-select form-select-sm">
                <option value="">All Staff Accounts</option>
                @foreach($staffList as $staffMember)
                    <option value="{{ $staffMember->id }}" {{ (string) $filters['user_id'] === (string) $staffMember->id ? 'selected' : '' }}>
                        {{ $staffMember->name }} ({{ $staffMember->username }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Date From</label>
            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $filters['date_from'] }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Date To</label>
            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $filters['date_to'] }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">IP Address</label>
            <input type="text" name="ip_address" class="form-control form-control-sm" value="{{ $filters['ip_address'] }}" placeholder="e.g. 127.0.0.1">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1 fw-bold">Filter</button>
            <a href="{{ route('staff.audit') }}" class="btn btn-sm btn-light border">Reset</a>
        </div>
    </form>
</div>

<!-- Per-User Login Frequency -->
<div class="card p-3 mb-4">
    <div class="px-2 pb-2 mb-2 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Per-User Login Frequency</h6>
        <small class="text-muted">Aggregated across filtered events</small>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Staff Member</th>
                    <th>Role</th>
                    <th>Account Status</th>
                    <th class="text-center">Login Count</th>
                    <th>Latest IP</th>
                    <th>Last Login At</th>
                </tr>
            </thead>
            <tbody>
                @forelse($perUserFrequency as $entry)
                    <tr>
                        <td class="ps-3 fw-bold">
                            {{ $entry['user']->name ?? 'Unknown' }}
                            <small class="text-muted fw-normal">({{ $entry['user']->username ?? '-' }})</small>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $entry['user']->role ?? '-' }}</span></td>
                        <td>
                            <span class="badge {{ ($entry['user']->status ?? '') === 'ACTIVE' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                {{ $entry['user']->status ?? 'UNKNOWN' }}
                            </span>
                        </td>
                        <td class="text-center fw-bold text-primary">{{ $entry['login_count'] }}</td>
                        <td><code>{{ $entry['last_ip'] ?? '-' }}</code></td>
                        <td class="text-muted small">
                            {{ $entry['last_login_at'] ? \Carbon\Carbon::parse($entry['last_login_at'])->format('d M Y, h:i A') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted small">No login events match the selected filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Detailed Security Login Audit Trail -->
<div class="card p-3">
    <div class="px-2 pb-2 mb-2 border-bottom">
        <h6 class="fw-bold mb-0">Detailed Authentication Audit Log</h6>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Timestamp</th>
                    <th>Staff Name</th>
                    <th>Role</th>
                    <th>IP Address</th>
                    <th>User Agent</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="ps-3 small fw-semibold">
                            {{ $log->login_at ? $log->login_at->format('d M Y, h:i:s A') : '-' }}
                        </td>
                        <td>
                            <div class="fw-bold small">{{ $log->user->name ?? 'Deleted User' }}</div>
                            <small class="text-muted">{{ $log->user->username ?? '-' }}</small>
                        </td>
                        <td><span class="badge bg-light text-secondary border">{{ $log->user->role ?? '-' }}</span></td>
                        <td><code>{{ $log->ip_address ?? '-' }}</code></td>
                        <td class="text-muted small text-truncate" style="max-width: 320px;" title="{{ $log->user_agent }}">
                            {{ $log->user_agent ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted small">No login records found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
