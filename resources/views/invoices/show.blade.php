@extends('layouts.admin')

@section('content')
<style>
    .doc-control-bar {
        background: #FFFFFF;
        border-radius: 20px;
        padding: 0.9rem 1.35rem;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.025);
    }

    .mode-switch-group {
        background-color: #F1F5F9;
        padding: 0.3rem;
        border-radius: 14px;
        display: inline-flex;
        gap: 0.25rem;
    }

    .mode-btn {
        border: none;
        background: transparent;
        color: #64748B;
        font-size: 0.82rem;
        font-weight: 700;
        padding: 0.5rem 1rem;
        border-radius: 10px;
        transition: all 0.15s ease;
    }

    .mode-btn.active {
        background: #FFFFFF;
        color: #1D4ED8;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
    }

    .invoice-sheet {
        background: #FFFFFF;
        border-radius: 24px;
        padding: 2.75rem;
        box-shadow: 0 4px 24px rgba(15, 23, 42, 0.03);
    }

    .info-sub-box {
        background-color: #F8FAFC;
        border: 1px solid #EEF2F6;
        border-radius: 16px;
        padding: 1rem 1.25rem;
    }

    .dispatch-alert-box {
        background-color: #FEF2F2;
        border: 1px solid #FECACA;
        border-radius: 14px;
        padding: 0.85rem 1.15rem;
    }

    .soft-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.73rem;
        font-weight: 700;
        padding: 0.35em 0.8em;
        border-radius: 8px;
    }

    .pill-paid { background-color: #DCFCE7; color: #15803D; }
    .pill-hutang { background-color: #FEE2E2; color: #DC2626; }
    .pill-lhdn { background-color: #E0F2FE; color: #0284C7; }
    .pill-lhdn-invalid { background-color: #FEE2E2; color: #DC2626; }
    .pill-lhdn-draft { background-color: #FEF3C7; color: #B45309; }

    .btn-telegram {
        background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
        color: #FFFFFF;
        border: none;
        box-shadow: 0 4px 12px rgba(2, 132, 199, 0.22);
    }

    .btn-telegram:hover {
        background: linear-gradient(135deg, #0369A1 0%, #075985 100%);
        color: #FFFFFF;
    }

    @media print {
        body { background: #FFFFFF !important; padding: 0 !important; }
        .app-shell { background: #FFFFFF !important; box-shadow: none !important; border: none !important; border-radius: 0 !important; }
        .invoice-sheet { box-shadow: none !important; padding: 0 !important; border-radius: 0 !important; }
    }
</style>

<div class="container-fluid px-0" style="max-width: 1080px;">
    @if(session('success'))
        <div class="alert alert-success border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3 d-print-none">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3 d-print-none">
            <i class="bi bi-exclamation-circle-fill me-1"></i> {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-3 d-print-none">
            <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
        </div>
    @endif

    <!-- Top Action & Mode Toggle Bar -->
    <div class="doc-control-bar d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 d-print-none">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="fw-bold small text-secondary me-1">Document Mode:</span>
            <div class="mode-switch-group" role="group">
                <button type="button" id="btn-mode-invoice" class="mode-btn active" onclick="setDocMode('INVOICE')">
                    <i class="bi bi-receipt me-1"></i> Tax Invoice / E-Invoice (Priced)
                </button>
                <button type="button" id="btn-mode-do" class="mode-btn" onclick="setDocMode('DO')">
                    <i class="bi bi-truck me-1"></i> Lorry Delivery Order - DO (Unpriced)
                </button>
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2">
            <a href="{{ route('orders.index') }}" class="btn btn-light border text-secondary fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Orders
            </a>
            <a href="{{ route('invoice.pdf', $order->id) }}" class="btn btn-light border text-danger fw-semibold">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Download PDF
            </a>
            <a href="{{ route('invoice.ubl', ['order' => $order->id, 'format' => 'json']) }}" class="btn btn-light border text-dark fw-semibold">
                <i class="bi bi-filetype-json me-1"></i> UBL JSON
            </a>
            <a href="{{ route('invoice.ubl', ['order' => $order->id, 'format' => 'xml']) }}" class="btn btn-light border text-dark fw-semibold">
                <i class="bi bi-filetype-xml me-1"></i> UBL XML
            </a>
            <button type="button" class="btn btn-telegram fw-bold px-3" data-bs-toggle="modal" data-bs-target="#sendTelegramModal">
                <i class="bi bi-telegram me-1"></i> Telegram
            </button>
            <button class="btn btn-primary fw-bold px-3" onclick="window.print()">
                <i class="bi bi-printer-fill me-1"></i> Print
            </button>
        </div>
    </div>

    <!-- Local MyInvois Lifecycle Control Strip -->
    @if(in_array($order->lhdn_status, ['DRAFT', 'INVALID', 'VALID', 'VALIDATED', 'CANCELLED'], true))
    <div class="doc-control-bar d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 d-print-none">
        <div class="small">
            @if($order->lhdn_status === 'INVALID')
                <span class="fw-bold text-danger"><i class="bi bi-x-octagon-fill me-1"></i>MyInvois Validation Errors:</span>
                <ul class="mb-0 ps-3 mt-1 text-danger">
                    @foreach(($order->lhdn_errors ?? []) as $err)
                        <li><code>{{ $err['code'] ?? 'ERR' }}</code> — {{ $err['message'] ?? 'Validation error' }}</li>
                    @endforeach
                </ul>
            @elseif($order->lhdn_status === 'DRAFT')
                <span class="fw-bold text-warning-emphasis"><i class="bi bi-pencil-square me-1"></i>Draft Document:</span> Not yet submitted to the local MyInvois simulator.
            @elseif($order->lhdn_status === 'CANCELLED')
                <span class="fw-bold text-danger"><i class="bi bi-slash-circle-fill me-1"></i>Cancelled:</span>
                {{ $order->cancellation_reason }}
                @if($order->lhdn_cancelled_at)
                    ({{ $order->lhdn_cancelled_at->format('d M Y, h:i A') }})
                @endif
            @elseif($order->canBeCancelled())
                <span class="fw-bold text-success"><i class="bi bi-patch-check-fill me-1"></i>MyInvois Validated</span>
                <span class="text-muted ms-1">• Cancellation window open ({{ $order->remainingCancellationHours() }}h remaining of 72h limit)</span>
            @else
                <span class="fw-bold text-secondary"><i class="bi bi-lock-fill me-1"></i>72-Hour Cancellation Lock Active</span>
                <span class="text-muted ms-1">• Past 72 hours since validation; issue a Credit Note for adjustments.</span>
            @endif
        </div>

        <div class="d-flex align-items-center gap-2">
            @if(($order->document_type_code ?? '01') === '01' && in_array($order->lhdn_status, ['VALID', 'VALIDATED'], true) && !empty($order->lhdn_uuid))
                <a href="{{ route('invoice.adjust.create', $order->id) }}" class="btn btn-outline-primary fw-bold">
                    <i class="bi bi-file-diff me-1"></i> Issue Credit / Debit / Refund Note
                </a>
            @endif

            @if(in_array($order->lhdn_status, ['DRAFT', 'INVALID'], true))
                <form action="{{ route('invoice.resubmit', $order->id) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary fw-bold">
                        <i class="bi bi-cloud-upload me-1"></i> Submit / Resubmit to MyInvois
                    </button>
                </form>
            @endif

            @if($order->canBeCancelled())
                <button type="button" class="btn btn-outline-danger fw-bold" data-bs-toggle="modal" data-bs-target="#cancelEinvoiceModal">
                    <i class="bi bi-x-circle me-1"></i> Cancel E-Invoice
                </button>
            @endif
        </div>
    </div>
    @endif

    @php
        $supplier = \App\Models\SupplierProfile::current();
        $lhdnBadgeClass = match($order->lhdn_status) {
            'INVALID', 'CANCELLED' => 'pill-lhdn-invalid',
            'DRAFT' => 'pill-lhdn-draft',
            default => 'pill-lhdn',
        };
    @endphp

    <!-- Printable Invoice / DO Sheet -->
    <div class="invoice-sheet">
        <div class="row g-4 mb-4 pb-4 border-bottom align-items-start">
            <!-- Left: Store Info & Site Address -->
            <div class="col-sm-6">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center bg-primary text-white" style="width: 36px; height: 36px;">
                        <i class="bi bi-grid-fill"></i>
                    </div>
                    <h4 class="fw-bold mb-0">{{ $supplier->company_name }}</h4>
                </div>
                <div class="text-secondary small">{{ $supplier->address }}, {{ $supplier->postcode }} {{ $supplier->city }}</div>
                <div class="text-muted" style="font-size: 0.78rem;">
                    LHDN TIN: {{ $supplier->lhdn_tin }} &nbsp;•&nbsp; BRN: {{ $supplier->brn_ssm }} &nbsp;•&nbsp; MSIC: {{ $supplier->msic_code }} &nbsp;•&nbsp; SST Reg: {{ $supplier->sst_reg_no ?: 'N/A' }}
                </div>

                @if($order->delivery_type === 'SITE_DELIVERY')
                    <div class="dispatch-alert-box mt-3">
                        <div class="fw-bold text-uppercase text-danger" style="font-size: 0.72rem; letter-spacing: 0.03em;">
                            <i class="bi bi-geo-alt-fill me-1"></i> Lorry Dispatch / Site Delivery To:
                        </div>
                        <div class="fw-bold text-dark small mt-1">{{ $order->delivery_address }}</div>
                    </div>
                @endif

                <div class="info-sub-box mt-3 d-inline-flex align-items-center gap-3 price-col">
                    <img src="{{ $qrDataUri }}" alt="Verification QR" style="width: 78px; height: 78px;">
                    <div class="small">
                        <div class="fw-bold text-dark">MyInvois QR Verification</div>
                        @if($order->lhdn_uuid)
                            <div class="text-muted" style="font-size: 0.72rem;">Scan to verify UUID online</div>
                            <a href="{{ $qrTargetUrl }}" target="_blank" class="small fw-semibold text-primary text-decoration-none">Open Verification Page</a>
                        @else
                            <div class="text-muted" style="font-size: 0.72rem;">Receipt Reference QR</div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right: Document Title, Metadata & Customer Box -->
            <div class="col-sm-6 text-sm-end">
                @php
                    $docTitle = match($order->document_type_code ?? '01') {
                        '02' => 'LHDN CREDIT NOTE (02)',
                        '03' => 'LHDN DEBIT NOTE (03)',
                        '04' => 'LHDN REFUND NOTE (04)',
                        default => $order->invoice_type === 'LHDN_EINVOICE' ? 'LHDN VALIDATED E-INVOICE' : 'STANDARD RECEIPT / INVOICE',
                    };
                @endphp
                <h4 class="fw-bold text-primary mb-2" id="doc-title">{{ $docTitle }}</h4>
                @if($order->original_order_id)
                    <div class="small mb-1 price-col">
                        <span class="text-muted">Parent Invoice:</span>
                        <a href="{{ route('invoice.show', $order->original_order_id) }}" class="fw-bold text-primary text-decoration-none">
                            #{{ str_pad($order->original_order_id, 6, '0', STR_PAD_LEFT) }}
                        </a>
                        @if($order->original_lhdn_uuid)
                            <div class="text-muted" style="font-size: 0.7rem;">Ref UUID: <code>{{ $order->original_lhdn_uuid }}</code></div>
                        @endif
                    </div>
                @endif
                <div class="small mb-1"><span class="text-muted">Order / Ref No:</span> <strong class="text-dark">#{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</strong></div>
                <div class="small mb-1"><span class="text-muted">Date:</span> <strong class="text-dark">{{ $order->created_at->format('d M Y, h:i A') }}</strong></div>
                <div class="small mb-2"><span class="text-muted">Issued By:</span> <strong class="text-dark">{{ $order->user->name ?? 'Staff' }}</strong></div>

                <div class="mt-2 price-col">
                    <span class="soft-pill {{ $order->payment_status === 'CREDIT_HUTANG' ? 'pill-hutang' : 'pill-paid' }}">
                        {{ $order->payment_status === 'CREDIT_HUTANG' ? 'CREDIT TERM (HUTANG)' : 'PAID (' . $order->payment_method . ')' }}
                    </span>
                    <span class="soft-pill {{ $lhdnBadgeClass }} ms-1">{{ $order->lhdn_status }}</span>
                </div>

                @if($order->lhdn_uuid)
                    <div class="text-muted mt-2 price-col" style="font-size: 0.75rem;">
                        <strong>LHDN UUID:</strong> <code>{{ $order->lhdn_uuid }}</code>
                    </div>
                @elseif($order->lhdn_uin)
                    <div class="text-muted mt-1 price-col" style="font-size: 0.76rem;">
                        <strong>LHDN UIN:</strong> {{ $order->lhdn_uin }}
                    </div>
                @endif
                @if($order->lhdn_long_id)
                    <div class="text-muted price-col" style="font-size: 0.72rem;">
                        <strong>Long ID:</strong> {{ $order->lhdn_long_id }}
                    </div>
                @endif
                @if($order->lhdn_validated_at)
                    <div class="text-muted price-col" style="font-size: 0.72rem;">
                        <strong>Validated At:</strong> {{ $order->lhdn_validated_at->format('d M Y, h:i A') }}
                    </div>
                @endif

                @if($order->customer)
                    <div class="info-sub-box mt-3 text-start d-inline-block">
                        <div class="small">
                            <span class="text-muted d-block" style="font-size: 0.7rem;">CUSTOMER / CONTRACTOR</span>
                            <strong>{{ $order->customer->name }}</strong> <span class="text-muted">({{ $order->customer->phone }})</span>
                            @if($order->customer->lhdn_tin)
                                <div class="text-muted mt-1" style="font-size: 0.73rem;">
                                    TIN: <code>{{ $order->customer->lhdn_tin }}</code>
                                    @if($order->customer->id_type && $order->customer->id_value)
                                        &nbsp;•&nbsp; {{ $order->customer->id_type }}: {{ $order->customer->id_value }}
                                    @endif
                                </div>
                            @endif
                            @if($order->customer->telegram_chat_id)
                                <div class="text-info fw-semibold mt-1" style="font-size: 0.73rem;">
                                    <i class="bi bi-telegram me-1"></i>Telegram ID: {{ $order->customer->telegram_chat_id }}
                                </div>
                            @endif
                        </div>
                        @if($order->payment_status === 'CREDIT_HUTANG')
                            <div class="text-danger fw-bold mt-1 price-col" style="font-size: 0.78rem;">
                                Updated Account Debt: RM {{ number_format((float) $order->customer->current_debt, 2) }}
                            </div>
                        @else
                            <div class="text-success fw-bold mt-1 price-col" style="font-size: 0.78rem;">
                                Loyalty Points Earned: +{{ $order->points_earned ?: floor($order->total_amount / 10) }}
                                @if((int) $order->points_redeemed > 0)
                                    &nbsp;•&nbsp; Redeemed: -{{ $order->points_redeemed }} pts
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <!-- Line Items Table -->
        <div class="table-responsive mb-4">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 7%;">#</th>
                        <th>Hardware Item Description & SKU</th>
                        <th class="text-center" style="width: 18%;">Qty & Unit</th>
                        <th class="text-end price-col" style="width: 18%;">Unit Price (RM)</th>
                        <th class="text-end price-col" style="width: 18%;">Subtotal (RM)</th>
                        <th class="text-center do-col d-none" style="width: 25%;">Site Check (Tick)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $idx => $item)
                    <tr>
                        <td class="text-muted fw-semibold">{{ $idx + 1 }}</td>
                        <td>
                            <div class="fw-bold">{{ $item->product->name ?? 'Hardware Item' }}</div>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                SKU: {{ $item->product->sku ?? '-' }} &nbsp;•&nbsp; LHDN Class: {{ $item->lhdn_class_code ?: ($item->product?->lhdn_class_code ?: '022') }}
                                @if((float) $item->sst_rate > 0)
                                    &nbsp;•&nbsp; SST: {{ number_format((float) $item->sst_rate, 0) }}% (RM {{ number_format((float) $item->tax_amount, 2) }})
                                @endif
                            </small>
                        </td>
                        <td class="text-center fw-bold">
                            {{ $item->quantity }} {{ $item->unit_sold ?? $item->product->unit_type }}
                        </td>
                        <td class="text-end price-col">{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="text-end fw-bold price-col">{{ number_format((float) $item->subtotal, 2) }}</td>
                        <td class="text-center do-col d-none fw-semibold text-secondary">[ &nbsp;&nbsp;&nbsp; ] Verified Good</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Invoice Totals Footer -->
        <div class="row align-items-center price-col pt-2">
            <div class="col-sm-7">
                @if($order->raw_ai_prompt)
                    <div class="info-sub-box small text-muted">
                        <strong class="text-dark d-block mb-1"><i class="bi bi-whatsapp text-success me-1"></i>Parsed from Contractor Message:</strong>
                        "{{ $order->raw_ai_prompt }}"
                    </div>
                @endif
            </div>
            <div class="col-sm-5">
                @php
                    $displaySubtotal = ((float) $order->subtotal) > 0 ? (float) $order->subtotal : (float) $order->total_amount;
                @endphp
                <div class="info-sub-box">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">Payment Status</span>
                        <span class="fw-bold small">{{ $order->payment_status }} ({{ $order->payment_method }})</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small">Subtotal</span>
                        <span class="fw-semibold small">RM {{ number_format($displaySubtotal, 2) }}</span>
                    </div>
                    @if((float) $order->discount_amount > 0)
                    <div class="d-flex justify-content-between align-items-center mb-1 text-success">
                        <span class="small">Loyalty Discount ({{ $order->points_redeemed }} pts)</span>
                        <span class="fw-semibold small">-RM {{ number_format((float) $order->discount_amount, 2) }}</span>
                    </div>
                    @endif
                    @if((float) $order->tax_amount > 0)
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">SST Tax</span>
                        <span class="fw-semibold small">+RM {{ number_format((float) $order->tax_amount, 2) }}</span>
                    </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="fw-bold">Total Amount</span>
                        <span class="fs-4 fw-bold text-primary">RM {{ number_format((float) $order->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Linked Adjustment Notes (Credit / Debit / Refund) -->
        @if($order->adjustmentNotes->isNotEmpty())
        <div class="mt-4 pt-3 border-top price-col d-print-none">
            <h6 class="fw-bold small mb-2">Linked Adjustment Notes (02 / 03 / 04)</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Note ID</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Reason</th>
                            <th class="text-end">Amount (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->adjustmentNotes as $note)
                            <tr>
                                <td>
                                    <a href="{{ route('invoice.show', $note->id) }}" class="fw-bold text-decoration-none">
                                        #{{ str_pad($note->id, 6, '0', STR_PAD_LEFT) }}
                                    </a>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $note->document_type_code }}</span></td>
                                <td><span class="badge bg-primary-subtle text-primary">{{ $note->lhdn_status }}</span></td>
                                <td class="small text-muted">{{ $note->adjustment_reason }}</td>
                                <td class="text-end fw-bold">RM {{ number_format((float) $note->total_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Lorry Delivery Order (DO) Signature Footer -->
        <div class="do-col d-none mt-5 pt-4 border-top">
            <p class="small text-muted mb-4">
                <strong>DELIVERY ORDER TERMS:</strong> Please inspect all hardware materials (quantities, grades, and dimensions) upon lorry unloading. Claims for shortages or damaged goods ("barang tak cukup / rosak") will not be entertained once this Delivery Order is signed.
            </p>
            <div class="row text-center mt-5 pt-4">
                <div class="col-4">
                    <div class="border-top border-dark pt-2 mx-3 fw-bold small">Prepared By (Storekeeper)</div>
                    <small class="text-muted" style="font-size: 0.74rem;">Name & Date</small>
                </div>
                <div class="col-4">
                    <div class="border-top border-dark pt-2 mx-3 fw-bold small">Dispatched By (Lorry Driver)</div>
                    <small class="text-muted" style="font-size: 0.74rem;">Vehicle No & Signature</small>
                </div>
                <div class="col-4">
                    <div class="border-top border-dark pt-2 mx-3 fw-bold small">Received By (Site Supervisor)</div>
                    <small class="text-muted" style="font-size: 0.74rem;">Company Chop, IC & Signature</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Cancel E-Invoice (72-Hour Window) -->
@if($order->canBeCancelled())
<div class="modal fade d-print-none" id="cancelEinvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
        <div class="modal-content border-0 shadow" style="border-radius: 22px;">
            <form action="{{ route('invoice.cancel', $order->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <h6 class="fw-bold text-danger mb-1"><i class="bi bi-x-octagon-fill me-1"></i> Cancel MyInvois E-Invoice</h6>
                    <p class="text-muted small mb-3">
                        This action cancels UUID <code>{{ $order->lhdn_uuid }}</code> inside the 72-hour LHDN grace window. A mandatory cancellation reason is required.
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Cancellation Reason</label>
                        <textarea name="cancellation_reason" class="form-control" rows="3" placeholder="e.g. Wrong buyer TIN or duplicate checkout entry" required minlength="5"></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light border flex-grow-1" data-bs-dismiss="modal">Keep Invoice</button>
                        <button type="submit" class="btn btn-danger flex-grow-1 fw-bold">Confirm Cancellation</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modal: Send / Resend E-Invoice to Customer Telegram -->
<div class="modal fade d-print-none" id="sendTelegramModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow" style="border-radius: 22px;">
            <form action="{{ route('invoice.telegram', $order->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4 text-center">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                         style="width: 56px; height: 56px; background-color: #E0F2FE; color: #0284C7; font-size: 1.6rem;">
                        <i class="bi bi-telegram"></i>
                    </div>

                    <h6 class="fw-bold mb-1">Dispatch Telegram E-Invoice</h6>
                    <p class="text-muted small mb-3">
                        Send AI-formatted E-Invoice <strong>#{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</strong> directly to
                        <strong>{{ $order->customer->name ?? 'Walk-in Customer' }}</strong>.
                    </p>

                    <div class="text-start mb-3">
                        <label class="form-label small fw-semibold">Recipient Telegram Chat ID</label>
                        <input type="text"
                               name="telegram_chat_id"
                               class="form-control"
                               value="{{ $order->customer->telegram_chat_id ?? '' }}"
                               placeholder="e.g. 123456789 (leave blank to use store default)">
                        <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                            @if($order->customer)
                                Enter a new Chat ID to update <strong>{{ $order->customer->name }}</strong>'s profile, or leave blank to use their saved ID or the store default.
                            @else
                                Enter a Telegram Chat ID, or leave blank to send to the configured store default.
                            @endif
                        </small>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light border flex-grow-1" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-telegram flex-grow-1 fw-bold">
                            <i class="bi bi-send-fill me-1"></i> Send Now
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function setDocMode(mode) {
        const priceCols = document.querySelectorAll('.price-col');
        const doCols = document.querySelectorAll('.do-col');
        const title = document.getElementById('doc-title');
        const btnInv = document.getElementById('btn-mode-invoice');
        const btnDo = document.getElementById('btn-mode-do');

        if (mode === 'DO') {
            priceCols.forEach(el => el.classList.add('d-none'));
            doCols.forEach(el => el.classList.remove('d-none'));
            title.innerText = 'DELIVERY ORDER (DO)';
            title.className = 'fw-bold text-dark mb-2';
            btnDo.classList.add('active');
            btnInv.classList.remove('active');
        } else {
            priceCols.forEach(el => el.classList.remove('d-none'));
            doCols.forEach(el => el.classList.add('d-none'));
            title.innerText = '{{ $order->invoice_type === "LHDN_EINVOICE" ? "LHDN VALIDATED E-INVOICE" : "STANDARD RECEIPT / INVOICE" }}';
            title.className = 'fw-bold text-primary mb-2';
            btnInv.classList.add('active');
            btnDo.classList.remove('active');
        }
    }

    @if($order->delivery_type === 'SITE_DELIVERY')
        document.addEventListener('DOMContentLoaded', () => setDocMode('DO'));
    @endif
</script>
@endsection
