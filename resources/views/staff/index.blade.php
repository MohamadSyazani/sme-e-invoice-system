@extends('layouts.admin')

@section('content')
<style>
    .staff-avatar {
        width: 42px;
        height: 42px;
        border-radius: 13px;
        background: linear-gradient(135deg, #E0F2FE 0%, #BAE6FD 100%);
        color: #0284C7;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .soft-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.73rem;
        font-weight: 700;
        padding: 0.35em 0.75em;
        border-radius: 8px;
    }

    .pill-owner {
        background-color: #DBEAFE;
        color: #1D4ED8;
    }

    .pill-cashier {
        background-color: #DCFCE7;
        color: #15803D;
    }

    .pill-active {
        background-color: #DCFCE7;
        color: #15803D;
    }

    .pill-inactive {
        background-color: #FEE2E2;
        color: #DC2626;
    }
</style>

<!-- Module Top Tabs -->
@include('partials.module-tabs', ['module' => 'settings'])

<!-- Header Row -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-0">Staff & Cashier Accounts</h4>
        <small class="text-muted">Manage POS terminal logins, role permissions, and account lifecycle ({{ $activeCount }} active • {{ $inactiveCount }} inactive) — <strong>Deactivate</strong> suspends logins while keeping LHDN audit history; <strong>Delete</strong> permanently removes accounts with zero orders.</small>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('staff.audit') }}" class="btn btn-light border text-dark fw-semibold">
            <i class="bi bi-shield-check text-primary me-1"></i> Security Audit Report
        </a>
        <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#newStaffModal">
            <i class="bi bi-person-plus-fill me-1"></i> Add Cashier / Staff
        </button>
    </div>
</div>

@php
    $inlineErrors = collect($errors->all())
        ->reject(fn ($message) => is_string(session('error')) && $message === session('error'))
        ->values();
@endphp
@if($inlineErrors->isNotEmpty())
    <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $inlineErrors->first() }}
    </div>
@endif

<!-- Staff Table Card -->
<div class="card p-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Staff Name</th>
                    <th>Login Username</th>
                    <th>System Role</th>
                    <th>Status</th>
                    <th>Created Date</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($staff as $member)
                <tr class="{{ $member->status === 'INACTIVE' ? 'opacity-75' : '' }}">
                    <td class="ps-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="staff-avatar">
                                {{ strtoupper(substr($member->name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="fw-bold">{{ $member->name }}</div>
                                @if($member->id === Auth::id())
                                    <small class="text-primary fw-semibold" style="font-size: 0.72rem;">Current Session</small>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <code class="text-dark fw-bold bg-light px-2 py-1 rounded border">{{ $member->username }}</code>
                    </td>
                    <td>
                        <span class="soft-pill {{ $member->role === 'OWNER' ? 'pill-owner' : 'pill-cashier' }}">
                            <i class="bi {{ $member->role === 'OWNER' ? 'bi-shield-lock-fill' : 'bi-person-badge-fill' }}"></i>
                            {{ $member->role }}
                        </span>
                    </td>
                    <td>
                        <span class="soft-pill {{ $member->status === 'ACTIVE' ? 'pill-active' : 'pill-inactive' }}">
                            <i class="bi {{ $member->status === 'ACTIVE' ? 'bi-check-circle-fill' : 'bi-slash-circle-fill' }}"></i>
                            {{ $member->status }}
                        </span>
                    </td>
                    <td class="text-muted small">
                        {{ $member->created_at ? $member->created_at->format('d M Y') : 'N/A' }}
                    </td>
                    <td class="text-end pe-3">
                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                            <button type="button"
                                    class="btn btn-sm btn-light border text-primary fw-semibold"
                                    data-action="{{ route('staff.update', $member->id) }}"
                                    data-name="{{ $member->name }}"
                                    data-username="{{ $member->username }}"
                                    data-role="{{ $member->role }}"
                                    onclick="openEditStaffModal(this)"
                                    title="Edit Staff">
                                <i class="bi bi-pencil-square"></i> Edit
                            </button>

                            @if($member->id !== Auth::id())
                                <form action="{{ route('staff.toggle-status', $member->id) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm-title="{{ $member->status === 'ACTIVE' ? 'Deactivate Staff Account?' : 'Reactivate Staff Account?' }}"
                                      data-confirm-message="{{ $member->status === 'ACTIVE' ? 'Suspend terminal access for '.$member->name.' (@'.$member->username.') while preserving all LHDN order and login history?' : 'Restore terminal login access for '.$member->name.' (@'.$member->username.')?' }}"
                                      data-confirm-button="{{ $member->status === 'ACTIVE' ? 'Deactivate' : 'Reactivate' }}"
                                      data-confirm-variant="{{ $member->status === 'ACTIVE' ? 'warning' : 'primary' }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-sm btn-light border {{ $member->status === 'ACTIVE' ? 'text-warning' : 'text-success' }} fw-semibold"
                                            title="{{ $member->status === 'ACTIVE' ? 'Suspend login access while keeping LHDN audit history' : 'Restore login access for this staff account' }}">
                                        <i class="bi {{ $member->status === 'ACTIVE' ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                        {{ $member->status === 'ACTIVE' ? 'Deactivate' : 'Reactivate' }}
                                    </button>
                                </form>

                                <form action="{{ route('staff.destroy', $member->id) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm-title="Permanently Delete Staff Account?"
                                      data-confirm-message="Permanently delete {{ $member->name }} ({{ '@'.$member->username }})? Only accounts with zero recorded orders/e-Invoices can be deleted; otherwise use Deactivate."
                                      data-confirm-button="Delete Permanently"
                                      data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-sm btn-light border text-danger fw-semibold"
                                            title="Permanently delete account (only allowed when zero orders/e-Invoices exist)">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </form>
                            @else
                                <span class="text-muted small ms-1">—</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal 1: Register Cashier / Staff -->
<div class="modal fade" id="newStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <form action="{{ route('staff.store') }}" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold">Register Cashier / Staff Account</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Ahmad (Cashier)" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Login Username</label>
                            <input type="text" name="username" class="form-control" placeholder="e.g. cashier2" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Role Permission</label>
                            <select name="role" class="form-select" required>
                                <option value="CASHIER">CASHIER (POS & Sales)</option>
                                <option value="OWNER">OWNER (Full Access)</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Initial Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Min 8 chars (letters + numbers)" minlength="8" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Edit Staff Account -->
<div class="modal fade" id="editStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <form id="editStaffForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold">Edit Staff Account & Role</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" id="editStaffName" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Login Username</label>
                            <input type="text" name="username" id="editStaffUsername" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Role Permission</label>
                            <select name="role" id="editStaffRole" class="form-select" required>
                                <option value="CASHIER">CASHIER</option>
                                <option value="OWNER">OWNER</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">New Password (Optional)</label>
                        <input type="password" name="password" class="form-control" placeholder="Leave blank to keep (8+ chars, letters + numbers)" minlength="8">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openEditStaffModal(btnEl) {
        document.getElementById('editStaffForm').action = btnEl.dataset.action;
        document.getElementById('editStaffName').value = btnEl.dataset.name;
        document.getElementById('editStaffUsername').value = btnEl.dataset.username;
        document.getElementById('editStaffRole').value = btnEl.dataset.role;

        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('editStaffModal'));
        modal.show();
    }
</script>
@endsection
