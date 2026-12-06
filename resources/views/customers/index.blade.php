@extends('layouts.admin')

@section('content')
<style>
    .customer-top-bar {
        background: #FFFFFF;
        border-radius: 20px;
        padding: 0.9rem 1.35rem;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.025);
    }

    .customer-search-input {
        border: none;
        background: transparent;
        outline: none;
        width: 100%;
        font-size: 0.88rem;
        color: #0F172A;
    }

    .customer-filter-pill {
        border: 1px solid #E2E8F0;
        background: #F8FAFC;
        color: #64748B;
        border-radius: 10px;
        padding: 0.38rem 0.85rem;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        text-decoration: none;
    }

    .customer-filter-pill.active, .customer-filter-pill:hover {
        background: #E0F2FE;
        color: #0284C7;
        border-color: #BAE6FD;
    }

    .customer-avatar {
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

    .pill-contractor {
        background-color: #E0F2FE;
        color: #0284C7;
    }

    .pill-walkin {
        background-color: #F1F5F9;
        color: #64748B;
    }

    .pill-loyalty {
        background-color: #FEF3C7;
        color: #B45309;
    }

    .pill-debt-alert {
        background-color: #FEE2E2;
        color: #DC2626;
    }

    .pill-clear {
        background-color: #DCFCE7;
        color: #15803D;
    }

    .credit-progress {
        height: 5px;
        background-color: #F1F5F9;
        border-radius: 999px;
        overflow: hidden;
        width: 130px;
        margin-top: 5px;
    }

    .credit-progress-bar {
        height: 100%;
        border-radius: 999px;
    }
</style>

<!-- Module Top Tabs -->
@include('partials.module-tabs', ['module' => 'customers'])

<!-- Header Row -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Buyer Tax Directory, Credit Limits & Loyalty</h4>
        <small class="text-muted">Manage Malaysian LHDN TIN/BRN tax profiles, contractor Hutang exposure, and loyalty points</small>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('customers.einvoice-requests.index') }}" class="btn btn-light border text-dark fw-semibold">
            <i class="bi bi-inbox text-primary me-1"></i> Self-Service Claims
        </a>
        @if(Auth::user()->role === 'OWNER')
        <a href="{{ route('customers.report') }}" class="btn btn-light border text-dark fw-semibold">
            <i class="bi bi-clipboard2-data text-primary me-1"></i> Compliance Report
        </a>
        @endif
        <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#newCustomerModal">
            <i class="bi bi-plus-lg me-1"></i> Register Customer / Contractor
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

<!-- Search & Quick Filter Bar -->
<div class="customer-top-bar d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div class="d-flex align-items-center gap-2 flex-grow-1" style="min-width: 220px;">
        <i class="bi bi-search text-muted"></i>
        <input type="text" id="customer_search_input" class="customer-search-input" placeholder="Search company name, phone, email, or LHDN TIN..." oninput="filterCustomers()">
    </div>
    <div class="d-flex align-items-center gap-1 flex-wrap">
        <a href="{{ route('customers.index', ['status' => 'active']) }}" class="customer-filter-pill {{ $statusFilter === 'active' ? 'active' : '' }}">Active ({{ $activeCount }})</a>
        <a href="{{ route('customers.index', ['status' => 'archived']) }}" class="customer-filter-pill {{ $statusFilter === 'archived' ? 'active' : '' }}">Archived ({{ $archivedCount }})</a>
        <a href="{{ route('customers.index', ['status' => 'all']) }}" class="customer-filter-pill {{ $statusFilter === 'all' ? 'active' : '' }}">All</a>

        <button type="button" class="customer-filter-pill active ms-1" onclick="setCustomerFilter('ALL', this)">All Tiers</button>
        <button type="button" class="customer-filter-pill" onclick="setCustomerFilter('CONTRACTOR', this)">Contractors</button>
        <button type="button" class="customer-filter-pill" onclick="setCustomerFilter('DEBT', this)">Active Hutang</button>
        <button type="button" class="customer-filter-pill" onclick="setCustomerFilter('WALK_IN', this)">Walk-in</button>
    </div>
</div>

<!-- Main Customers Table Card -->
<div class="card p-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Customer / Company Name</th>
                    <th>LHDN Tax Profile</th>
                    <th>Hutang (Current Debt)</th>
                    <th>Credit Limit</th>
                    <th>Loyalty Points</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                @php
                    $isContractor = $customer->customer_type === 'CONTRACTOR';
                    $hasDebt = $customer->current_debt > 0;
                    $availableCredit = max(0, $customer->credit_limit - $customer->current_debt);
                    $usagePct = $customer->credit_limit > 0 ? min(100, round(($customer->current_debt / $customer->credit_limit) * 100)) : 0;
                    $isTaxReady = $customer->isTaxReady();
                @endphp
                <tr class="customer-row {{ ($customer->status ?? 'ACTIVE') === 'ARCHIVED' ? 'opacity-75' : '' }}"
                    data-search="{{ strtolower($customer->name . ' ' . $customer->phone . ' ' . ($customer->trade_code ?? '') . ' ' . ($customer->email ?? '') . ' ' . ($customer->lhdn_tin ?? '') . ' ' . ($customer->id_value ?? '')) }}"
                    data-type="{{ $customer->customer_type }}"
                    data-debt="{{ $hasDebt ? '1' : '0' }}">
                    <td class="ps-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="customer-avatar">
                                {{ strtoupper(substr($customer->name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="fw-bold">
                                    {{ $customer->name }}
                                    @if($customer->trade_code)
                                        <span class="badge bg-primary-subtle text-primary ms-1" style="font-size: 0.68rem;">
                                            {{ $customer->trade_code }}
                                        </span>
                                    @endif
                                    <span class="soft-pill {{ $isContractor ? 'pill-contractor' : 'pill-walkin' }} ms-1" style="font-size: 0.66rem;">
                                        {{ $customer->customer_type }}
                                    </span>
                                    @if(($customer->status ?? 'ACTIVE') === 'ARCHIVED')
                                        <span class="badge bg-secondary-subtle text-secondary ms-1">ARCHIVED</span>
                                    @endif
                                </div>
                                <small class="text-muted" style="font-size: 0.75rem;">
                                    <i class="bi bi-telephone me-1"></i>{{ $customer->phone }}
                                    @if($customer->email)
                                        <span class="mx-1">•</span>{{ $customer->email }}
                                    @endif
                                </small>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if($isTaxReady)
                            <span class="soft-pill pill-clear"><i class="bi bi-patch-check-fill"></i> Tax Ready</span>
                        @else
                            <span class="soft-pill pill-walkin"><i class="bi bi-exclamation-circle"></i> Incomplete</span>
                        @endif
                        @if($customer->lhdn_tin)
                            <div class="text-muted mt-1" style="font-size: 0.73rem;">
                                TIN: <code>{{ $customer->lhdn_tin }}</code>
                                @if($customer->id_type && $customer->id_value)
                                    • {{ $customer->id_type }}: {{ $customer->id_value }}
                                @endif
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($hasDebt)
                            <span class="fw-bold text-danger">RM {{ number_format((float) $customer->current_debt, 2) }}</span>
                        @else
                            <span class="text-muted small">RM 0.00</span>
                        @endif
                    </td>
                    <td>
                        @if($isContractor)
                            <div class="fw-bold small">RM {{ number_format((float) $customer->credit_limit, 2) }}</div>
                            <div class="credit-progress">
                                <div class="credit-progress-bar" style="width: {{ $usagePct }}%; background-color: {{ $usagePct > 80 ? '#EF4444' : '#38BDF8' }};"></div>
                            </div>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                Available: <strong class="text-success">RM {{ number_format($availableCredit, 2) }}</strong>
                            </small>
                        @else
                            <span class="text-muted small">Cash Only</span>
                        @endif
                    </td>
                    <td>
                        <span class="soft-pill pill-loyalty">
                            <i class="bi bi-star-fill"></i> {{ $customer->loyalty_points }} pts
                        </span>
                    </td>
                    <td class="text-end pe-3">
                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                            @if($customer->trade_code && isset($tradePassQrMap[$customer->id]))
                                <button type="button"
                                        class="btn btn-sm btn-light border text-dark fw-semibold"
                                        data-name="{{ $customer->name }}"
                                        data-trade-code="{{ $customer->trade_code }}"
                                        data-tax-ready="{{ $isTaxReady ? '1' : '0' }}"
                                        data-phone="{{ $customer->phone }}"
                                        data-qr="{{ $tradePassQrMap[$customer->id] }}"
                                        onclick="openTradePassModal(this)"
                                        title="Open Digital Trade Pass QR">
                                    <i class="bi bi-qr-code text-primary me-1"></i> Trade Pass
                                </button>
                            @endif

                            <button type="button"
                                    class="btn btn-sm btn-light border text-primary fw-semibold"
                                    data-action="{{ route('customers.update', $customer->id) }}"
                                    data-name="{{ $customer->name }}"
                                    data-phone="{{ $customer->phone }}"
                                    data-email="{{ $customer->email }}"
                                    data-telegram="{{ $customer->telegram_chat_id }}"
                                    data-type="{{ $customer->customer_type }}"
                                    data-limit="{{ number_format((float) $customer->credit_limit, 2, '.', '') }}"
                                    data-tin="{{ $customer->lhdn_tin }}"
                                    data-id-type="{{ $customer->id_type }}"
                                    data-id-value="{{ $customer->id_value }}"
                                    data-sst="{{ $customer->sst_reg_no }}"
                                    data-address="{{ $customer->address_line }}"
                                    data-postcode="{{ $customer->postcode }}"
                                    data-city="{{ $customer->city }}"
                                    data-state="{{ $customer->state_code }}"
                                    onclick="openEditCustomerModal(this)"
                                    title="Edit Buyer Profile">
                                <i class="bi bi-pencil-square"></i>
                            </button>

                            @if($hasDebt && Auth::user()->role === 'OWNER')
                                <button class="btn btn-sm btn-primary fw-semibold"
                                        type="button"
                                        onclick="openRepayModal('{{ route('customers.repay', $customer->id) }}', '{{ addslashes($customer->name) }}', {{ $customer->current_debt }})">
                                    <i class="bi bi-cash-coin me-1"></i> Settle
                                </button>
                            @elseif($hasDebt)
                                <span class="soft-pill pill-debt-alert">Owner Approval Req.</span>
                            @endif

                            @if(Auth::user()->role === 'OWNER' && !$customer->isDefaultWalkIn())
                                @if(($customer->status ?? 'ACTIVE') === 'ARCHIVED')
                                    <form action="{{ route('customers.restore', $customer->id) }}"
                                          method="POST"
                                          class="d-inline"
                                          data-confirm-title="Restore Customer Account?"
                                          data-confirm-message="Restore {{ $customer->name }} to active POS selection?"
                                          data-confirm-button="Restore Customer"
                                          data-confirm-variant="primary">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-light border text-success fw-semibold" title="Restore Buyer">
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('customers.archive', $customer->id) }}"
                                          method="POST"
                                          class="d-inline"
                                          data-confirm-title="Archive Customer Account?"
                                          data-confirm-message="Archive {{ $customer->name }}? They will be hidden from active POS selection until restored."
                                          data-confirm-button="Archive Customer"
                                          data-confirm-variant="danger">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Archive Buyer">
                                            <i class="bi bi-archive"></i>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted small">No customer accounts found for this filter.</td>
                </tr>
                @endforelse

                <tr id="customer_no_results" class="d-none">
                    <td colspan="6" class="text-center py-5 text-muted small">No matching customer or contractor accounts found.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@if(Auth::user()->role === 'OWNER')
<!-- Modal 1: Settle Contractor Hutang -->
<div class="modal fade" id="repayHutangModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <form id="repayHutangForm" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold">Settle Contractor Hutang</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="p-3 rounded-4 mb-3" style="background-color: #F8FAFC; border: 1px solid #EEF2F6;">
                        <small class="text-muted d-block" style="font-size: 0.74rem;">CONTRACTOR ACCOUNT</small>
                        <div class="fw-bold text-dark mb-2" id="repayCustomerName">-</div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <span class="text-muted small">Outstanding Debt</span>
                            <span class="fw-bold text-danger" id="repayCurrentDebt">RM 0.00</span>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Amount Paid (RM)</label>
                        <input type="number" step="0.01" name="repayment_amount" id="repayAmountInput" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold">Confirm Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modal 2: Register Customer / Contractor (Shared Cashier & Owner) -->
<div class="modal fade" id="newCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <form action="{{ route('customers.store') }}" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold">Register Customer / Contractor</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name / Construction Company</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Binaan Maju Jaya Enterprise" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Phone Number</label>
                            <input type="text" name="phone" class="form-control" placeholder="012-3456789" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Email (Optional)</label>
                            <input type="email" name="email" class="form-control" placeholder="billing@company.com">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">
                            <i class="bi bi-telegram text-info me-1"></i>Telegram Chat ID (Optional - For Auto E-Invoice)
                        </label>
                        <input type="text" name="telegram_chat_id" class="form-control" placeholder="e.g. 819203948 (Customer sends /start to bot)">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Account Tier</label>
                            <select name="customer_type" id="new_customer_type" class="form-select" required
                                    onchange="document.getElementById('new_credit_limit').value = this.value === 'WALK_IN' ? '0.00' : '5000.00';">
                                <option value="CONTRACTOR">CONTRACTOR (Credit Allowed)</option>
                                <option value="WALK_IN">WALK-IN (Cash Only)</option>
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Credit Limit (RM)</label>
                            <input type="number" step="0.01" name="credit_limit" id="new_credit_limit" class="form-control" value="5000.00" required>
                        </div>
                    </div>

                    <div class="pt-2 border-top mt-3">
                        <div class="fw-bold small text-primary mb-2"><i class="bi bi-file-earmark-check me-1"></i>LHDN E-Invoice Tax Profile (Optional)</div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">LHDN TIN</label>
                                <input type="text" name="lhdn_tin" class="form-control text-uppercase" placeholder="e.g. C2584910200">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">ID Type</label>
                                <select name="id_type" class="form-select">
                                    <option value="">-- Optional --</option>
                                    @foreach($idTypeOptions as $type => $label)
                                        <option value="{{ $type }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">BRN / NRIC / Passport</label>
                                <input type="text" name="id_value" class="form-control" placeholder="12-digit BRN or NRIC">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">SST Reg No. (Optional)</label>
                                <input type="text" name="sst_reg_no" class="form-control" placeholder="Optional">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Billing Address Line</label>
                                <input type="text" name="address_line" class="form-control" placeholder="Street & Lot No.">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Postcode</label>
                                <input type="text" name="postcode" class="form-control" maxlength="5" placeholder="70450">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">City</label>
                                <input type="text" name="city" class="form-control" placeholder="Seremban">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">State</label>
                                <select name="state_code" class="form-select">
                                    <option value="">-- Select State --</option>
                                    @foreach($stateOptions as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold">Save Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 3: Edit Customer / Contractor Tax Profile (Shared Cashier & Owner) -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <form id="editCustomerForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold">Edit Buyer & LHDN Tax Profile</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name / Construction Company</label>
                        <input type="text" name="name" id="edit_cust_name" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Phone Number</label>
                            <input type="text" name="phone" id="edit_cust_phone" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Email (Optional)</label>
                            <input type="email" name="email" id="edit_cust_email" class="form-control">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Telegram Chat ID</label>
                            <input type="text" name="telegram_chat_id" id="edit_cust_telegram" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Account Tier</label>
                            <select name="customer_type" id="edit_cust_type" class="form-select" required>
                                <option value="CONTRACTOR">CONTRACTOR</option>
                                <option value="WALK_IN">WALK_IN</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Credit Limit (RM)</label>
                            <input type="number" step="0.01" name="credit_limit" id="edit_cust_limit" class="form-control" required>
                        </div>
                    </div>

                    <div class="pt-2 border-top mt-2">
                        <div class="fw-bold small text-primary mb-2"><i class="bi bi-file-earmark-check me-1"></i>LHDN E-Invoice Tax Profile</div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">LHDN TIN</label>
                                <input type="text" name="lhdn_tin" id="edit_cust_tin" class="form-control text-uppercase">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">ID Type</label>
                                <select name="id_type" id="edit_cust_id_type" class="form-select">
                                    <option value="">-- Optional --</option>
                                    @foreach($idTypeOptions as $type => $label)
                                        <option value="{{ $type }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">BRN / NRIC / Passport</label>
                                <input type="text" name="id_value" id="edit_cust_id_value" class="form-control">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">SST Reg No.</label>
                                <input type="text" name="sst_reg_no" id="edit_cust_sst" class="form-control">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Billing Address Line</label>
                                <input type="text" name="address_line" id="edit_cust_address" class="form-control">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Postcode</label>
                                <input type="text" name="postcode" id="edit_cust_postcode" class="form-control" maxlength="5">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">City</label>
                                <input type="text" name="city" id="edit_cust_city" class="form-control">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">State</label>
                                <select name="state_code" id="edit_cust_state" class="form-select">
                                    <option value="">-- Select State --</option>
                                    @foreach($stateOptions as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold">Save Buyer Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 4: Printable Digital Trade Pass -->
<div class="modal fade" id="tradePassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content border-0 shadow" style="border-radius: 22px;">
            <div class="modal-header border-0 pb-0 d-print-none">
                <h6 class="modal-title fw-bold"><i class="bi bi-qr-code-scan text-primary me-2"></i>Digital Trade Pass</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="p-3 rounded-4 border bg-light mb-3">
                    <span class="badge bg-primary-subtle text-primary fw-bold px-3 py-2 mb-2" id="trade_pass_code">CON-000</span>
                    <h5 class="fw-bold text-dark mb-1" id="trade_pass_name">-</h5>
                    <div class="small text-muted mb-2" id="trade_pass_phone">-</div>
                    <div class="mb-3">
                        <span class="badge" id="trade_pass_tax_badge">Tax Ready</span>
                    </div>
                    <div class="bg-white p-3 rounded-4 border d-inline-block">
                        <img id="trade_pass_qr_img" src="" alt="Contractor Trade Pass QR" style="width: 170px; height: 170px; display: block;">
                    </div>
                    <small class="text-muted d-block mt-2" style="font-size: 0.74rem;">
                        Flash this Trade Pass or quote the Trade Code at the POS counter — no need to repeat TIN, BRN, or IC.
                    </small>
                </div>
                <div class="d-flex gap-2 d-print-none">
                    <button type="button" class="btn btn-light border flex-grow-1" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary fw-bold flex-grow-1" onclick="window.print()">
                        <i class="bi bi-printer-fill me-1"></i> Print Trade Pass
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let currentCustomerFilter = 'ALL';

    function setCustomerFilter(type, btnEl) {
        currentCustomerFilter = type;
        document.querySelectorAll('button.customer-filter-pill').forEach(b => b.classList.remove('active'));
        btnEl.classList.add('active');
        filterCustomers();
    }

    function filterCustomers() {
        const query = document.getElementById('customer_search_input').value.toLowerCase().trim();
        const rows = document.querySelectorAll('.customer-row');
        let visible = 0;

        rows.forEach(row => {
            const matchesSearch = !query || row.dataset.search.includes(query);
            const matchesFilter =
                currentCustomerFilter === 'ALL' ||
                (currentCustomerFilter === 'CONTRACTOR' && row.dataset.type === 'CONTRACTOR') ||
                (currentCustomerFilter === 'WALK_IN' && row.dataset.type === 'WALK_IN') ||
                (currentCustomerFilter === 'DEBT' && row.dataset.debt === '1');

            if (matchesSearch && matchesFilter) {
                row.classList.remove('d-none');
                visible++;
            } else {
                row.classList.add('d-none');
            }
        });

        const noRes = document.getElementById('customer_no_results');
        if (noRes && rows.length > 0) {
            noRes.classList.toggle('d-none', visible > 0);
        }
    }

    function openRepayModal(actionUrl, customerName, currentDebt) {
        document.getElementById('repayHutangForm').action = actionUrl;
        document.getElementById('repayCustomerName').innerText = customerName;
        document.getElementById('repayCurrentDebt').innerText = 'RM ' + parseFloat(currentDebt).toFixed(2);

        const input = document.getElementById('repayAmountInput');
        input.max = currentDebt;
        input.value = parseFloat(currentDebt).toFixed(2);

        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('repayHutangModal'));
        modal.show();
    }

    function openEditCustomerModal(btnEl) {
        document.getElementById('editCustomerForm').action = btnEl.dataset.action;
        document.getElementById('edit_cust_name').value = btnEl.dataset.name || '';
        document.getElementById('edit_cust_phone').value = btnEl.dataset.phone || '';
        document.getElementById('edit_cust_email').value = btnEl.dataset.email || '';
        document.getElementById('edit_cust_telegram').value = btnEl.dataset.telegram || '';
        document.getElementById('edit_cust_type').value = btnEl.dataset.type || 'CONTRACTOR';
        document.getElementById('edit_cust_limit').value = btnEl.dataset.limit || '0.00';
        document.getElementById('edit_cust_tin').value = btnEl.dataset.tin || '';
        document.getElementById('edit_cust_id_type').value = btnEl.dataset.idType || '';
        document.getElementById('edit_cust_id_value').value = btnEl.dataset.idValue || '';
        document.getElementById('edit_cust_sst').value = btnEl.dataset.sst || '';
        document.getElementById('edit_cust_address').value = btnEl.dataset.address || '';
        document.getElementById('edit_cust_postcode').value = btnEl.dataset.postcode || '';
        document.getElementById('edit_cust_city').value = btnEl.dataset.city || '';
        document.getElementById('edit_cust_state').value = btnEl.dataset.state || '';

        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('editCustomerModal'));
        modal.show();
    }

    function openTradePassModal(btnEl) {
        document.getElementById('trade_pass_name').textContent = btnEl.dataset.name || '-';
        document.getElementById('trade_pass_code').textContent = btnEl.dataset.tradeCode || '-';
        document.getElementById('trade_pass_phone').textContent = btnEl.dataset.phone || '-';

        const taxBadge = document.getElementById('trade_pass_tax_badge');
        const isTaxReady = btnEl.dataset.taxReady === '1';
        taxBadge.className = isTaxReady
            ? 'badge bg-success-subtle text-success'
            : 'badge bg-warning-subtle text-warning-emphasis';
        taxBadge.textContent = isTaxReady ? 'LHDN Tax Ready' : 'Tax Profile Incomplete';

        document.getElementById('trade_pass_qr_img').src = btnEl.dataset.qr || '';

        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('tradePassModal'));
        modal.show();
    }
</script>
@endsection
