@extends('layouts.admin')

@section('content')
@include('partials.module-tabs', ['module' => 'orders'])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-0">Buyer Self-Service E-Invoice Requests</h4>
        <small class="text-muted">Review and validate buyer tax details submitted from POS receipt QR claim links ({{ $pendingCount }} pending)</small>
    </div>
    <a href="{{ route('customers.index') }}" class="btn btn-light border text-secondary fw-semibold">
        <i class="bi bi-arrow-left me-1"></i> Buyer Tax Directory
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <i class="bi bi-exclamation-circle-fill me-1"></i> {{ session('error') }}
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3">
        <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
    </div>
@endif

<div class="mb-3 d-flex gap-2 flex-wrap">
    @foreach(['ALL' => 'All Requests', 'PENDING' => 'Pending', 'APPROVED' => 'Approved', 'REJECTED' => 'Rejected'] as $code => $label)
        <a href="{{ route('customers.einvoice-requests.index', ['status' => $code]) }}"
           class="btn btn-sm {{ $statusFilter === $code ? 'btn-primary' : 'btn-light border text-secondary' }} fw-semibold">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Receipt</th>
                    <th>Buyer & Tax Identity</th>
                    <th>Billing Address</th>
                    <th>Status</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('invoice.show', $req->order_id) }}" class="fw-bold text-decoration-none">
                                #{{ str_pad($req->order_id, 6, '0', STR_PAD_LEFT) }}
                            </a>
                            <div class="small text-muted">
                                RM {{ number_format((float) ($req->order->total_amount ?? 0), 2) }}
                            </div>
                        </td>
                        <td>
                            <div class="fw-bold small">{{ $req->buyer_name }}</div>
                            <small class="text-muted">
                                TIN: <code>{{ $req->buyer_tin }}</code> • {{ $req->id_type }}: {{ $req->id_value }}
                            </small>
                        </td>
                        <td class="small text-muted">
                            {{ $req->buyer_address }}, {{ $req->postcode }} {{ $req->city }} (State {{ $req->state_code }})
                        </td>
                        <td>
                            @php
                                $pill = match($req->status) {
                                    'APPROVED' => 'bg-success-subtle text-success',
                                    'REJECTED' => 'bg-danger-subtle text-danger',
                                    default => 'bg-warning-subtle text-warning-emphasis',
                                };
                            @endphp
                            <span class="badge {{ $pill }}">{{ $req->status }}</span>
                            @if($req->rejection_reason)
                                <div class="small text-danger mt-1">{{ $req->rejection_reason }}</div>
                            @endif
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            @if($req->status === 'PENDING')
                                <form action="{{ route('customers.einvoice-requests.approve', $req->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                                        <i class="bi bi-check2-circle me-1"></i> Approve & Validate
                                    </button>
                                </form>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger fw-semibold ms-1"
                                        onclick="openRejectRequestModal('{{ route('customers.einvoice-requests.reject', $req->id) }}', '{{ addslashes($req->buyer_name) }}')">
                                    Reject
                                </button>
                            @else
                                <span class="text-muted small">
                                    {{ $req->processed_at ? $req->processed_at->format('d M Y') : '-' }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted small">No buyer self-service e-Invoice requests found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <form id="rejectRequestForm" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <h6 class="fw-bold text-danger mb-1">Reject E-Invoice Request</h6>
                    <p class="small text-muted mb-3">Provide a reason for rejecting <strong id="rejectBuyerName">-</strong>'s request:</p>
                    <textarea name="rejection_reason" class="form-control mb-3" rows="3" placeholder="e.g. Invalid BRN number provided" required minlength="5"></textarea>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light border flex-grow-1" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger flex-grow-1 fw-bold">Confirm Rejection</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openRejectRequestModal(actionUrl, buyerName) {
        document.getElementById('rejectRequestForm').action = actionUrl;
        document.getElementById('rejectBuyerName').innerText = buyerName;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('rejectRequestModal')).show();
    }
</script>
@endsection
