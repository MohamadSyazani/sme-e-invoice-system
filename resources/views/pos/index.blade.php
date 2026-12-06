@extends('layouts.admin')

@section('content')
<style>
    /* Royal Blue AI Parser Bar */
    .ai-parser-card {
        background: linear-gradient(135deg, #1E3A8A 0%, #1D4ED8 65%, #2563EB 100%);
        border-radius: 20px;
        padding: 1.15rem 1.35rem;
        color: #FFFFFF;
        box-shadow: 0 8px 22px rgba(29, 78, 216, 0.18);
    }

    .ai-parser-input {
        background-color: rgba(255, 255, 255, 0.95) !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 0.6rem 1rem !important;
        font-size: 0.86rem !important;
        color: #0F172A !important;
    }

    /* Modal Warning Pills */
    .ai-warn-pill {
        display: inline-block;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.15rem 0.5rem;
        border-radius: 6px;
        margin-right: 0.35rem;
        text-transform: uppercase;
    }

    .pill-capped {
        background-color: #FEF3C7;
        color: #D97706;
        border: 1px solid #FCD34D;
    }

    .pill-unmatched {
        background-color: #FEE2E2;
        color: #DC2626;
        border: 1px solid #FCA5A5;
    }

    .pos-modal-list-box {
        background-color: #F8FAFC;
        border: 1px solid #EEF2F6;
        border-radius: 14px;
        padding: 0.85rem 1rem;
        text-align: left;
        max-height: 220px;
        overflow-y: auto;
    }

    .pos-modal-item {
        font-size: 0.82rem;
        color: #334155;
        padding: 0.4rem 0;
        border-bottom: 1px dashed #E2E8F0;
        line-height: 1.45;
    }

    .pos-modal-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .pos-modal-item:first-child {
        padding-top: 0;
    }

    /* Clean Floating Product Cards */
    .pos-product-card {
        background: #FFFFFF;
        border: none;
        border-radius: 18px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.025);
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        overflow: hidden;
    }

    .pos-product-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
    }

    .pos-product-img {
        height: 160px;
        background-color: #F8FAFC;
        position: relative;
        overflow: hidden;
        padding: 0.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .pos-product-img img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        border-radius: 8px;
    }

    .catalog-filter-bar {
        background: #FFFFFF;
        border-radius: 16px;
        padding: 0.65rem 1rem;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.025);
    }

    .filter-pill {
        border: 1px solid #E2E8F0;
        background: #F8FAFC;
        color: #64748B;
        border-radius: 10px;
        padding: 0.35rem 0.8rem;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .filter-pill.active, .filter-pill:hover {
        background: #E0F2FE;
        color: #0284C7;
        border-color: #BAE6FD;
    }

    .stock-pill {
        position: absolute;
        top: 10px;
        right: 10px;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.3em 0.65em;
        border-radius: 8px;
    }

    .stock-ok {
        background-color: #E0F2FE;
        color: #0284C7;
    }

    .stock-low {
        background-color: #FEE2E2;
        color: #DC2626;
    }

    .bulk-pill {
        background-color: #F0F9FF;
        color: #0369A1;
        border: 1px solid #BAE6FD;
        border-radius: 8px;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.25rem 0.5rem;
        display: block;
    }

    /* Right-Hand White Checkout Panel */
    .pos-checkout-panel {
        background: #FFFFFF;
        border-radius: 24px;
        box-shadow: 0 4px 24px rgba(15, 23, 42, 0.03);
        display: flex;
        flex-direction: column;
        height: calc(100vh - 4.5rem);
        overflow: hidden;
    }

    /* Cart Item Row */
    .cart-row {
        padding: 0.85rem 0;
        border-bottom: 1px solid #F1F5F9;
    }

    .cart-row:last-child {
        border-bottom: none;
    }

    .cart-mini-input {
        background-color: #F8FAFC !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 8px !important;
        padding: 0.3rem 0.5rem !important;
        font-size: 0.82rem !important;
        font-weight: 600;
    }

    .unit-switch-btn {
        background-color: #E0F2FE;
        color: #0284C7;
        border: none;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.15rem 0.45rem;
    }

    .unit-switch-btn:hover {
        background-color: #BAE6FD;
        color: #0369A1;
    }

    .checkout-footer {
        background-color: #FAFBFD;
        border-top: 1px solid #EEF2F6;
        padding: 1.15rem 1.35rem;
    }

    .form-label-pos {
        font-size: 0.75rem;
        font-weight: 700;
        color: #64748B;
        margin-bottom: 0.25rem;
    }

    .ai-example-chip {
        background-color: rgba(255, 255, 255, 0.16);
        color: #FFFFFF;
        border: 1px solid rgba(255, 255, 255, 0.32);
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 0.25rem 0.7rem;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .ai-example-chip:hover {
        background-color: rgba(255, 255, 255, 0.28);
        color: #FFFFFF;
    }

    .buyer-status-bar {
        background-color: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        padding: 0.65rem 0.85rem;
    }

    .member-result-card {
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        padding: 0.75rem 0.9rem;
        background-color: #FFFFFF;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
        text-align: left;
        width: 100%;
    }

    .member-result-card:hover {
        border-color: #2563EB;
        background-color: #F8FAFC;
    }

    @media (max-width: 991.98px) {
        #pos_product_grid {
            max-height: none !important;
            overflow: visible !important;
        }

        .pos-checkout-panel {
            height: auto;
            overflow: visible;
        }
    }
</style>

<div class="row g-4">
    <!-- LEFT COLUMN: CATALOG & AI PARSER -->
    <div class="col-12 col-lg-7 col-xl-8 d-flex flex-column min-w-0">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="fw-bold mb-0">SME Hardware POS</h4>
                <small class="text-muted">Click an item or paste a contractor message below</small>
            </div>
            <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background: #E0F2FE; color: #0284C7;">
                <i class="bi bi-shield-lock-fill me-1"></i> Floor Lock: Cost + 8% Active
            </span>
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

        <!-- Direct Smart AI Order Parser -->
        <div class="ai-parser-card mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <label for="ai_order_input" class="form-label fw-bold small text-white mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-stars text-info"></i>
                    <span>Smart AI Order Parser</span>
                </label>
                <small class="text-white text-opacity-75" style="font-size: 0.74rem;">
                    Paste a customer or WhatsApp item list — AI matches catalog SKUs and quantities automatically
                </small>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <input type="text" id="ai_order_input" class="form-control ai-parser-input flex-grow-1" placeholder="Paste WhatsApp/walk-in order (e.g. 5 beg simen YTL, 2 paip PVC 20mm, 1 tukul)...">
                <button class="btn btn-sky fw-bold flex-shrink-0 px-3" type="button" id="btn_parse_ai" onclick="parseContractorOrder()">
                    <i class="bi bi-stars me-1"></i> Add with AI
                </button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <small class="text-white text-opacity-75" style="font-size: 0.72rem;">Try an example:</small>
                <button type="button" class="ai-example-chip" onclick="useAiExample('5 beg simen, 2 paip PVC')">
                    <i class="bi bi-bag-plus me-1"></i>5 beg simen, 2 paip PVC
                </button>
                <button type="button" class="ai-example-chip" onclick="useAiExample('10 kotak skru, 2 tong cat putih')">
                    <i class="bi bi-bag-plus me-1"></i>10 kotak skru, 2 tong cat putih
                </button>
            </div>
        </div>

        <!-- Search & Filter Bar -->
        <div class="catalog-filter-bar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2 flex-grow-1" style="min-width: 200px;">
                <i class="bi bi-search text-muted"></i>
                <input type="text" id="pos_search_input" class="border-0 bg-transparent w-100 small" style="outline: none;" placeholder="Search item name or SKU..." oninput="filterPosCatalog()">
            </div>

            <div class="d-flex align-items-center gap-1 flex-wrap">
                <button type="button" class="filter-pill active" onclick="setPosFilter('ALL', this)">All</button>
                <button type="button" class="filter-pill" onclick="setPosFilter('BULK', this)">Bulk Available</button>
                <button type="button" class="filter-pill" onclick="setPosFilter('LOW', this)">Low Stock</button>

                <select id="pos_unit_filter" class="form-select form-select-sm py-1 ps-2 pe-4 ms-1" style="width: auto; font-size: 0.78rem; border-radius: 10px;" onchange="filterPosCatalog()">
                    <option value="">All Units</option>
                    @foreach($products->pluck('unit_type')->unique()->filter() as $unit)
                        <option value="{{ strtolower($unit) }}">{{ $unit }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3 overflow-auto pe-1" id="pos_product_grid" style="max-height: calc(100vh - 19rem);">
            @foreach($products as $product)
            @php
                $isLowStock = $product->stock_quantity <= $product->low_stock_threshold;
                $hasBulk = !empty($product->bulk_unit_type) && $product->bulk_conversion_rate > 1;
            @endphp
            <div class="col pos-product-item"
                 data-name="{{ strtolower($product->name) }}"
                 data-sku="{{ strtolower($product->sku) }}"
                 data-unit="{{ strtolower($product->unit_type) }}"
                 data-bulk="{{ $hasBulk ? '1' : '0' }}"
                 data-low="{{ $isLowStock ? '1' : '0' }}">
                <div class="pos-product-card h-100 d-flex flex-column" onclick="addToCart({{ $product->id }})">
                    <div class="pos-product-img">
                        <img src="{{ $product->display_image_url }}" alt="{{ $product->name }}">
                        <span class="stock-pill {{ !$isLowStock ? 'stock-ok' : 'stock-low' }}">
                            {{ $product->stock_quantity }} {{ $product->unit_type }}
                        </span>
                    </div>

                    <div class="p-3 d-flex flex-column flex-grow-1 justify-content-between">
                        <div>
                            <h6 class="fw-bold mb-1 text-truncate" style="font-size: 0.9rem;" title="{{ $product->name }}">{{ $product->name }}</h6>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="text-muted" style="font-size: 0.74rem;">{{ $product->sku }}</small>
                                <span class="fw-bold text-primary" style="font-size: 0.86rem;">RM {{ number_format($product->retail_selling_price, 2) }}<small class="text-muted fw-normal">/{{ $product->unit_type }}</small></span>
                            </div>
                        </div>

                        @if($hasBulk)
                            <div class="mt-2">
                                <span class="bulk-pill text-truncate">
                                    {{ $product->bulk_unit_type }} ({{ $product->bulk_conversion_rate }}): RM {{ number_format($product->bulk_selling_price, 2) }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach

            <div id="pos_no_results" class="col-12 text-center text-muted py-5 d-none small">
                <i class="bi bi-search fs-3 d-block mb-2 opacity-50"></i>
                No matching hardware items found.
            </div>
        </div>
    </div>

    <!-- RIGHT COLUMN: CURRENT ORDER & CHECKOUT -->
    <div class="col-12 col-lg-5 col-xl-4 min-w-0">
        <div class="pos-checkout-panel">
            <!-- Cart Header -->
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-0">Current Order & Bargaining</h6>
                    <small class="text-muted" style="font-size: 0.75rem;">Adjust quantities or negotiated unit prices</small>
                </div>
                <button class="btn btn-sm btn-light border text-secondary py-1 px-3" onclick="clearCart()">Clear</button>
            </div>

            <!-- Cart Items List -->
            <div class="flex-grow-1 p-3 px-4 overflow-auto" id="cart-items">
                <div class="text-center text-muted mt-5 small">
                    <i class="bi bi-cart3 fs-2 d-block mb-2 text-secondary opacity-50"></i>
                    Cart is empty. Click a product or type what the customer needs in Smart AI Assistant.
                </div>
            </div>

            <!-- Checkout Form Footer -->
            <div class="checkout-footer">
                <form action="{{ route('pos.checkout') }}" method="POST" id="checkout-form" onsubmit="return validateCheckout()">
                    @csrf
                    <input type="hidden" name="cart_data" id="cart_data_input">
                    <input type="hidden" name="raw_ai_prompt" id="raw_ai_prompt_input">
                    <input type="hidden" name="customer_id" id="customer_id_input" value="">

                    <div class="mb-2">
                        <label class="form-label-pos">1. Buyer Mode</label>
                        <div id="buyer_status_bar" class="buyer-status-bar">
                            <!-- Default Anonymous Walk-In State -->
                            <div id="buyer_walkin_state">
                                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-light text-dark border fw-semibold">
                                            <i class="bi bi-person-check me-1 text-primary"></i>Walk-In Sale (No ID Needed)
                                        </span>
                                    </div>
                                    <button type="button" id="btn_open_member_modal" class="btn btn-sm btn-light border text-primary fw-semibold py-1 px-2" onclick="openMemberSearchModal()">
                                        + Link Member / Contractor
                                    </button>
                                </div>
                                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                    Need an e-Invoice? Walk-in buyers can scan the receipt QR later.
                                </small>
                            </div>

                            <!-- Linked Member / Contractor State -->
                            <div id="buyer_linked_state" class="d-none">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="fw-bold small text-dark text-truncate" id="linked_buyer_name">-</span>
                                            <span class="badge bg-primary-subtle text-primary fw-bold" id="linked_buyer_trade_code">CON-000</span>
                                            <span class="badge" id="linked_buyer_tax_badge">Tax Ready</span>
                                        </div>
                                        <small class="text-muted d-block mt-1" id="linked_buyer_meta" style="font-size: 0.73rem;"></small>
                                    </div>
                                    <button type="button" id="btn_reset_walkin" class="btn btn-sm btn-light border text-secondary fw-semibold py-1 px-2 flex-shrink-0" onclick="resetBuyerToWalkIn()">
                                        Reset to Walk-In
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div id="credit_banner" class="small mt-1 d-none p-2 rounded-3"></div>
                    </div>

                    <div id="loyalty_redeem_box" class="mb-2 p-2 rounded-3 bg-warning bg-opacity-10 border border-warning-subtle d-none">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-bold text-dark"><i class="bi bi-star-fill text-warning me-1"></i>Loyalty Points</span>
                            <span class="small fw-bold text-primary" id="available_points_label">0 pts</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <input type="number" name="redeem_points" id="redeem_points_input" class="form-control form-control-sm" min="0" step="100" value="0" oninput="updateCartUI()" placeholder="Redeem (100 = RM 10)">
                            <span class="small text-muted flex-shrink-0">100 pts = RM 10</span>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.7rem;">Order-level discount (does not alter item floor lock)</small>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-12 col-sm-4">
                            <label class="form-label-pos">2. Payment Term</label>
                            <select name="payment_status" id="payment_status_select" class="form-select form-select-sm" onchange="handlePaymentStatusChange()">
                                <option value="PAID">PAID NOW</option>
                                <option value="CREDIT_HUTANG">Credit Term (Hutang)</option>
                            </select>
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label-pos">Method</label>
                            <select name="payment_method" id="payment_method_select" class="form-select form-select-sm">
                                <option value="CASH">CASH</option>
                                <option value="DUITNOW_QR">DUITNOW QR</option>
                                <option value="BANK_TRANSFER">TRANSFER</option>
                            </select>
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label-pos">3. LHDN Mode</label>
                            <select name="invoice_type" class="form-select form-select-sm">
                                <option value="STANDARD_RECEIPT">Standard Receipt</option>
                                <option value="LHDN_EINVOICE">LHDN E-Invoice</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label-pos">4. Fulfillment / Lorry Dispatch</label>
                        <select name="delivery_type" id="delivery_type_select" class="form-select form-select-sm" onchange="toggleDeliveryAddress()">
                            <option value="COUNTER_PICKUP">Counter Self-Pickup</option>
                            <option value="SITE_DELIVERY">Lorry Site Delivery (Generates Unpriced DO)</option>
                        </select>
                        <input type="text" name="delivery_address" id="delivery_address_input" class="form-control form-control-sm mt-2 d-none" placeholder="Enter Site Address & Supervisor Phone for Lorry Driver...">
                    </div>

                    <div class="my-2 pt-2 border-top small">
                        <div class="d-flex justify-content-between text-muted">
                            <span>Subtotal</span>
                            <span id="cart-subtotal">RM 0.00</span>
                        </div>
                        <div class="d-flex justify-content-between text-success d-none" id="cart-discount-row">
                            <span>Loyalty Discount</span>
                            <span id="cart-discount">-RM 0.00</span>
                        </div>
                        <div class="d-flex justify-content-between text-muted d-none" id="cart-tax-row">
                            <span>SST Tax</span>
                            <span id="cart-tax">+RM 0.00</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <span class="fw-bold text-secondary">Grand Total</span>
                            <span class="fw-bold fs-4 text-primary" id="cart-total">RM 0.00</span>
                        </div>
                    </div>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="save_as_draft" value="1" id="save_as_draft_check">
                        <label class="form-check-label small fw-semibold text-secondary" for="save_as_draft_check">
                            Save as Draft E-Invoice (submit to MyInvois later)
                        </label>
                    </div>

                    <button type="submit" id="btn_checkout" class="btn btn-primary w-100 fw-bold py-2">
                        Complete Checkout & Dispatch
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Find Contractor / Member Modal -->
<div class="modal fade" id="memberSearchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 22px;">
            <div class="modal-header border-0 pb-2">
                <div>
                    <h6 class="modal-title fw-bold mb-0">Find Contractor / Member</h6>
                    <small class="text-muted">Search by company name, phone number (or last 4 digits), or Trade Code (e.g. CON-001)</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div id="member_hutang_hint" class="alert alert-warning border-0 rounded-3 py-2 px-3 small fw-semibold d-none mb-3">
                    <i class="bi bi-info-circle-fill me-1"></i> Credit Term (Hutang) requires linking a registered Contractor account.
                </div>

                <div class="input-group mb-3">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text"
                           id="member_search_input"
                           class="form-control border-start-0"
                           placeholder="Type name, phone / last 4 digits, or Trade Code (CON-001)..."
                           oninput="renderMemberSearchResults()"
                           onkeydown="handleMemberSearchKeydown(event)">
                </div>

                <div id="member_search_results" class="d-flex flex-column gap-2" style="max-height: 320px; overflow-y: auto;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Soft FinTech Popup Modal for POS Guardrails -->
<div class="modal fade" id="posFeedbackModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
        <div class="modal-content border-0 shadow" style="border-radius: 22px;">
            <div class="modal-body p-4 text-center">
                <div id="pos-modal-badge" class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                     style="width: 56px; height: 56px; background-color: #FEF3C7; color: #D97706; font-size: 1.5rem;">
                    <i id="pos-modal-icon" class="bi bi-exclamation-triangle-fill"></i>
                </div>

                <h6 class="fw-bold mb-1" id="pos-modal-title">AI Parser Warning</h6>
                <p class="text-muted small mb-3" id="pos-modal-subtitle">
                    Please review the following adjustments made to this order:
                </p>

                <div class="pos-modal-list-box mb-4" id="pos-modal-list"></div>

                <button type="button" id="pos-modal-btn" class="btn btn-primary w-100 fw-bold py-2" data-bs-dismiss="modal">
                    Got It, Continue
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Smart AI Assistant Result Modal -->
<div class="modal fade" id="aiAssistantResultModal" tabindex="-1" aria-labelledby="ai_result_modal_title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
        <div class="modal-content border-0 shadow" style="border-radius: 22px;">
            <div class="modal-header border-0 pb-2 pt-4 px-4 align-items-start">
                <div class="d-flex align-items-center gap-3">
                    <div id="ai_result_modal_icon_wrap" class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                         style="width: 44px; height: 44px; background-color: #DCFCE7; color: #15803D; font-size: 1.25rem;">
                        <i id="ai_result_modal_icon" class="bi bi-stars"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="ai_result_modal_title">Smart AI Order Parser</h6>
                        <small class="text-muted" id="ai_result_modal_subtitle">Order analysis summary</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div id="ai_result_modal_body" class="d-flex flex-column gap-3"></div>
            </div>
            <div class="modal-footer border-0 pt-1 pb-4 px-4">
                <button type="button" class="btn btn-primary w-100 fw-bold py-2" data-bs-dismiss="modal">
                    OK, Back to Cart
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    const catalog = @json($products->keyBy('id'));
    const customerDirectory = @json($posCustomerDirectory);
    let cart = [];
    let currentPosFilter = 'ALL';
    let linkedCustomer = null;

    function useAiExample(text) {
        const input = document.getElementById('ai_order_input');
        if (!input) return;
        input.value = text;
        input.focus();
    }

    function setAiButtonState(isLoading) {
        const btn = document.getElementById('btn_parse_ai');
        if (!btn) return;
        btn.disabled = isLoading;
        btn.replaceChildren();

        if (isLoading) {
            const spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm me-1';
            btn.appendChild(spinner);
            btn.appendChild(document.createTextNode(' Thinking...'));
        } else {
            const icon = document.createElement('i');
            icon.className = 'bi bi-stars me-1';
            btn.appendChild(icon);
            btn.appendChild(document.createTextNode(' Add with AI'));
        }
    }

    function showAiAssistantResultModal(options) {
        const modalEl = document.getElementById('aiAssistantResultModal');
        const iconWrap = document.getElementById('ai_result_modal_icon_wrap');
        const iconEl = document.getElementById('ai_result_modal_icon');
        const subtitleEl = document.getElementById('ai_result_modal_subtitle');
        const bodyEl = document.getElementById('ai_result_modal_body');
        if (!modalEl || !bodyEl) return;

        bodyEl.replaceChildren();

        const addedItems = Array.isArray(options.addedItems) ? options.addedItems : [];
        const unavailableItems = Array.isArray(options.unavailableItems) ? options.unavailableItems : [];
        const stockAdjustments = Array.isArray(options.stockAdjustments) ? options.stockAdjustments : [];
        const errorReason = options.errorReason ? String(options.errorReason) : '';

        if (errorReason) {
            iconWrap.style.backgroundColor = '#FEE2E2';
            iconWrap.style.color = '#DC2626';
            iconEl.className = 'bi bi-exclamation-circle-fill';
            subtitleEl.textContent = 'Could not complete automatic matching';

            const errBox = document.createElement('div');
            errBox.className = 'rounded-4 p-3 bg-danger bg-opacity-10 border border-danger-subtle';

            const errTitle = document.createElement('div');
            errTitle.className = 'fw-bold text-danger small mb-1';
            errTitle.textContent = 'Could not add items automatically';
            errBox.appendChild(errTitle);

            const errDesc = document.createElement('div');
            errDesc.className = 'small text-dark';
            errDesc.textContent = errorReason;
            errBox.appendChild(errDesc);

            bodyEl.appendChild(errBox);
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            return;
        }

        if (addedItems.length > 0) {
            if (unavailableItems.length > 0) {
                iconWrap.style.backgroundColor = '#FEF3C7';
                iconWrap.style.color = '#B45309';
                iconEl.className = 'bi bi-exclamation-triangle-fill';
                subtitleEl.textContent = 'Partial match — review missing items below';
            } else {
                iconWrap.style.backgroundColor = '#DCFCE7';
                iconWrap.style.color = '#15803D';
                iconEl.className = 'bi bi-check-circle-fill';
                subtitleEl.textContent = 'All requested items were added to your cart';
            }

            const greenBox = document.createElement('div');
            greenBox.className = 'rounded-4 p-3 bg-success bg-opacity-10 border border-success-subtle';

            const greenTitle = document.createElement('div');
            greenTitle.className = 'small fw-bold text-success mb-2';
            greenTitle.textContent = `Added to cart (${addedItems.length} ${addedItems.length === 1 ? 'item' : 'items'})`;
            greenBox.appendChild(greenTitle);

            const itemList = document.createElement('div');
            itemList.className = 'd-flex flex-column gap-1';
            addedItems.forEach(item => {
                const row = document.createElement('div');
                row.className = 'd-flex justify-content-between align-items-center gap-2 bg-white rounded-3 px-2 py-1 border border-success-subtle';

                const nameSpan = document.createElement('span');
                nameSpan.className = 'small fw-semibold text-dark text-truncate';
                nameSpan.textContent = String(item.name);

                const qtyBadge = document.createElement('span');
                qtyBadge.className = 'badge bg-success-subtle text-success fw-bold flex-shrink-0';
                qtyBadge.textContent = `${item.qty} ${item.unitLabel}`;

                row.appendChild(nameSpan);
                row.appendChild(qtyBadge);
                itemList.appendChild(row);
            });
            greenBox.appendChild(itemList);

            stockAdjustments.forEach(note => {
                const noteEl = document.createElement('div');
                noteEl.className = 'text-muted mt-2';
                noteEl.style.fontSize = '0.75rem';
                noteEl.textContent = String(note);
                greenBox.appendChild(noteEl);
            });

            bodyEl.appendChild(greenBox);
        } else {
            iconWrap.style.backgroundColor = '#FEE2E2';
            iconWrap.style.color = '#DC2626';
            iconEl.className = 'bi bi-exclamation-triangle-fill';
            subtitleEl.textContent = 'No items were added to your cart';

            const zeroBox = document.createElement('div');
            zeroBox.className = 'rounded-4 p-3 bg-danger bg-opacity-10 border border-danger-subtle';

            const zeroTitle = document.createElement('div');
            zeroTitle.className = 'fw-bold text-danger small mb-1';
            zeroTitle.textContent = 'Could not add items automatically';
            zeroBox.appendChild(zeroTitle);

            const zeroReason = document.createElement('div');
            zeroReason.className = 'small text-dark';
            zeroReason.textContent = unavailableItems.length > 0
                ? 'None of the requested items are available in stock right now. Please add items manually from the catalog.'
                : 'No matching products were found in the store catalog. Try simpler keywords or add items manually from the catalog.';
            zeroBox.appendChild(zeroReason);

            bodyEl.appendChild(zeroBox);
        }

        if (unavailableItems.length > 0) {
            const amberBox = document.createElement('div');
            amberBox.className = 'rounded-4 p-3 bg-warning bg-opacity-15 border border-warning-subtle';

            const amberHeading = document.createElement('div');
            amberHeading.className = 'small fw-bold text-dark mb-2';
            amberHeading.textContent = `Not sold in this store / currently out of stock (${unavailableItems.length} ${unavailableItems.length === 1 ? 'item' : 'items'}):`;
            amberBox.appendChild(amberHeading);

            const pillsWrap = document.createElement('div');
            pillsWrap.className = 'd-flex flex-wrap gap-1 mb-2';
            unavailableItems.forEach(itemName => {
                const pill = document.createElement('span');
                pill.className = 'badge rounded-pill bg-white text-dark border fw-semibold';
                pill.textContent = String(itemName);
                pillsWrap.appendChild(pill);
            });
            amberBox.appendChild(pillsWrap);

            const guidance = document.createElement('div');
            guidance.className = 'text-muted';
            guidance.style.fontSize = '0.76rem';
            guidance.textContent = 'These items were not added because they are not in your catalog or have 0 stock. Check spelling, search manually, or ask the Owner to add them.';
            amberBox.appendChild(guidance);

            bodyEl.appendChild(amberBox);
        }

        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function openMemberSearchModal(fromHutang = false) {
        const hintEl = document.getElementById('member_hutang_hint');
        if (hintEl) {
            hintEl.classList.toggle('d-none', !fromHutang);
        }
        const searchInput = document.getElementById('member_search_input');
        if (searchInput) {
            searchInput.value = '';
        }
        renderMemberSearchResults();
        const modalEl = document.getElementById('memberSearchModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
        setTimeout(() => searchInput?.focus(), 180);
    }

    function filterCustomerDirectory(query) {
        const q = (query || '').trim().toLowerCase();
        const digitsQuery = q.replace(/\D+/g, '');

        return customerDirectory.filter(cust => {
            if (!q) return true;
            const nameMatch = (cust.name || '').toLowerCase().includes(q);
            const phoneRaw = (cust.phone || '').toLowerCase();
            const phoneDigits = phoneRaw.replace(/\D+/g, '');
            const phoneMatch = phoneRaw.includes(q) || (digitsQuery.length > 0 && phoneDigits.includes(digitsQuery));
            const codeMatch = (cust.trade_code || '').toLowerCase().includes(q);
            return nameMatch || phoneMatch || codeMatch;
        });
    }

    function renderMemberSearchResults() {
        const container = document.getElementById('member_search_results');
        const input = document.getElementById('member_search_input');
        if (!container) return;

        const matches = filterCustomerDirectory(input ? input.value : '');
        container.replaceChildren();

        if (matches.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'text-center text-muted py-4 small';
            empty.textContent = 'No registered member or contractor matched your search.';
            container.appendChild(empty);
            return;
        }

        matches.forEach(cust => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'member-result-card';
            btn.addEventListener('click', () => selectLinkedCustomer(cust.id));

            const topRow = document.createElement('div');
            topRow.className = 'd-flex justify-content-between align-items-center gap-2 flex-wrap mb-1';

            const leftTitle = document.createElement('div');
            leftTitle.className = 'd-flex align-items-center gap-2 flex-wrap';

            const nameSpan = document.createElement('span');
            nameSpan.className = 'fw-bold text-dark small';
            nameSpan.textContent = cust.name;

            const codeBadge = document.createElement('span');
            codeBadge.className = 'badge bg-primary-subtle text-primary fw-bold';
            codeBadge.textContent = cust.trade_code || '-';

            const taxBadge = document.createElement('span');
            taxBadge.className = cust.is_tax_ready
                ? 'badge bg-success-subtle text-success'
                : 'badge bg-secondary-subtle text-secondary';
            taxBadge.textContent = cust.is_tax_ready ? 'Tax Ready' : 'Tax Incomplete';

            leftTitle.appendChild(nameSpan);
            leftTitle.appendChild(codeBadge);
            leftTitle.appendChild(taxBadge);

            const tierBadge = document.createElement('span');
            tierBadge.className = 'badge bg-light text-secondary border';
            tierBadge.textContent = cust.customer_type;

            topRow.appendChild(leftTitle);
            topRow.appendChild(tierBadge);
            btn.appendChild(topRow);

            const metaRow = document.createElement('div');
            metaRow.className = 'd-flex flex-wrap gap-3 text-muted';
            metaRow.style.fontSize = '0.75rem';

            const phoneText = document.createElement('span');
            phoneText.textContent = `Tel: ${cust.phone}`;
            metaRow.appendChild(phoneText);

            if (cust.customer_type === 'CONTRACTOR') {
                const creditText = document.createElement('span');
                creditText.textContent = `Available Credit: RM ${Number(cust.available_credit).toFixed(2)}`;
                metaRow.appendChild(creditText);
            }

            const ptsText = document.createElement('span');
            ptsText.textContent = `Points: ${cust.loyalty_points} pts`;
            metaRow.appendChild(ptsText);

            btn.appendChild(metaRow);
            container.appendChild(btn);
        });
    }

    function handleMemberSearchKeydown(event) {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const input = document.getElementById('member_search_input');
        const q = (input?.value || '').trim().toLowerCase();
        const matches = filterCustomerDirectory(q);
        const exactTradeMatch = matches.find(c => (c.trade_code || '').toLowerCase() === q);
        if (exactTradeMatch) {
            selectLinkedCustomer(exactTradeMatch.id);
        } else if (matches.length === 1) {
            selectLinkedCustomer(matches[0].id);
        }
    }

    function selectLinkedCustomer(customerId) {
        const cust = customerDirectory.find(c => Number(c.id) === Number(customerId));
        if (!cust) return;

        linkedCustomer = cust;
        document.getElementById('customer_id_input').value = String(cust.id);
        document.getElementById('buyer_walkin_state').classList.add('d-none');
        document.getElementById('buyer_linked_state').classList.remove('d-none');

        document.getElementById('linked_buyer_name').textContent = cust.name;
        document.getElementById('linked_buyer_trade_code').textContent = cust.trade_code || '-';

        const taxBadge = document.getElementById('linked_buyer_tax_badge');
        taxBadge.className = cust.is_tax_ready
            ? 'badge bg-success-subtle text-success'
            : 'badge bg-secondary-subtle text-secondary';
        taxBadge.textContent = cust.is_tax_ready ? 'Tax Ready' : 'Tax Incomplete';

        const metaEl = document.getElementById('linked_buyer_meta');
        if (cust.customer_type === 'CONTRACTOR') {
            metaEl.textContent = `Hutang: RM ${Number(cust.current_debt).toFixed(2)} / RM ${Number(cust.credit_limit).toFixed(2)} limit • ${cust.loyalty_points} pts`;
        } else {
            metaEl.textContent = `Member • ${cust.loyalty_points} pts`;
        }

        const modalEl = document.getElementById('memberSearchModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        updateCartUI();
    }

    function resetBuyerToWalkIn() {
        linkedCustomer = null;
        document.getElementById('customer_id_input').value = '';
        document.getElementById('buyer_walkin_state').classList.remove('d-none');
        document.getElementById('buyer_linked_state').classList.add('d-none');

        const paymentSelect = document.getElementById('payment_status_select');
        if (paymentSelect && paymentSelect.value === 'CREDIT_HUTANG') {
            paymentSelect.value = 'PAID';
        }
        updateCartUI();
    }

    function handlePaymentStatusChange() {
        const paymentStatus = document.getElementById('payment_status_select').value;
        if (paymentStatus === 'CREDIT_HUTANG' && !linkedCustomer) {
            openMemberSearchModal(true);
        }
        updateCreditBanner();
    }

    function showPosPopup(type, title, subtitle, entries) {
        const badge = document.getElementById('pos-modal-badge');
        const icon = document.getElementById('pos-modal-icon');
        const titleEl = document.getElementById('pos-modal-title');
        const subEl = document.getElementById('pos-modal-subtitle');
        const listEl = document.getElementById('pos-modal-list');
        const btnEl = document.getElementById('pos-modal-btn');

        if (type === 'error') {
            badge.style.backgroundColor = '#FEE2E2';
            badge.style.color = '#DC2626';
            icon.className = 'bi bi-shield-exclamation';
            btnEl.className = 'btn btn-danger w-100 fw-bold py-2';
        } else {
            badge.style.backgroundColor = '#FEF3C7';
            badge.style.color = '#D97706';
            icon.className = 'bi bi-exclamation-triangle-fill';
            btnEl.className = 'btn btn-primary w-100 fw-bold py-2';
        }

        titleEl.innerText = title;
        subEl.innerText = subtitle;
        listEl.replaceChildren();

        (entries || []).forEach(entry => {
            const row = document.createElement('div');
            row.className = 'pos-modal-item';

            if (typeof entry === 'string') {
                row.textContent = entry;
            } else if (entry && typeof entry === 'object') {
                if (entry.badge) {
                    const pill = document.createElement('span');
                    pill.className = `ai-warn-pill ${entry.badgeClass || 'pill-capped'}`;
                    pill.textContent = entry.badge;
                    row.appendChild(pill);
                    row.appendChild(document.createTextNode(' '));
                }

                if (Array.isArray(entry.segments)) {
                    entry.segments.forEach(seg => {
                        if (seg.bold) {
                            const strong = document.createElement('strong');
                            strong.textContent = seg.text;
                            row.appendChild(strong);
                        } else {
                            row.appendChild(document.createTextNode(seg.text));
                        }
                    });
                } else if (entry.text) {
                    row.appendChild(document.createTextNode(entry.text));
                }
            }

            listEl.appendChild(row);
        });

        const modalEl = document.getElementById('posFeedbackModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    function setPosFilter(filterType, btnEl) {
        currentPosFilter = filterType;
        document.querySelectorAll('.filter-pill').forEach(btn => btn.classList.remove('active'));
        btnEl.classList.add('active');
        filterPosCatalog();
    }

    function filterPosCatalog() {
        const query = document.getElementById('pos_search_input').value.toLowerCase().trim();
        const unitFilter = document.getElementById('pos_unit_filter').value;
        const items = document.querySelectorAll('.pos-product-item');
        let visibleCount = 0;

        items.forEach(item => {
            const matchesSearch = !query || item.dataset.name.includes(query) || item.dataset.sku.includes(query);
            const matchesUnit = !unitFilter || item.dataset.unit === unitFilter;
            const matchesPill =
                currentPosFilter === 'ALL' ||
                (currentPosFilter === 'BULK' && item.dataset.bulk === '1') ||
                (currentPosFilter === 'LOW' && item.dataset.low === '1');

            if (matchesSearch && matchesUnit && matchesPill) {
                item.classList.remove('d-none');
                visibleCount++;
            } else {
                item.classList.add('d-none');
            }
        });

        document.getElementById('pos_no_results').classList.toggle('d-none', visibleCount > 0);
    }

    function isValidBulkProduct(product) {
        return Boolean(product && product.bulk_unit_type && Number(product.bulk_conversion_rate) > 1);
    }

    function getConversionRate(product, saleMode) {
        if (saleMode === 'BULK' && isValidBulkProduct(product)) {
            return parseInt(product.bulk_conversion_rate, 10);
        }
        return 1;
    }

    function getRemainingBaseStock(product, excludeIndex = -1) {
        if (!product) return 0;
        const totalStock = Math.max(0, parseInt(product.stock_quantity, 10) || 0);
        const reservedBaseUnits = cart.reduce((sum, entry, idx) => {
            if (idx === excludeIndex || entry.id !== product.id) {
                return sum;
            }
            return sum + (entry.qty * getConversionRate(product, entry.sale_mode));
        }, 0);
        return Math.max(0, totalStock - reservedBaseUnits);
    }

    function getMaxAvailableQty(product, saleMode, excludeIndex = -1) {
        const rate = getConversionRate(product, saleMode);
        return Math.floor(getRemainingBaseStock(product, excludeIndex) / rate);
    }

    function addToCart(productId, forcedQty = 1, forcedMode = 'BASE', silent = false) {
        const p = catalog[productId];
        if (!p) return;

        const isBulk = (forcedMode === 'BULK' && isValidBulkProduct(p));
        const resolvedMode = isBulk ? 'BULK' : 'BASE';
        const unitLabel = isBulk ? p.bulk_unit_type : p.unit_type;
        const existingIndex = cart.findIndex(item => item.id === productId && item.sale_mode === resolvedMode);
        const maxQty = getMaxAvailableQty(p, resolvedMode, existingIndex);
        const remainingBase = getRemainingBaseStock(p, existingIndex);

        if (maxQty < 1) {
            if (!silent) {
                showPosPopup(
                    'warning',
                    'Stock Limit Reached',
                    'Insufficient warehouse stock for this unit:',
                    [{
                        badge: 'Stock Cap',
                        badgeClass: 'pill-capped',
                        segments: [
                            { text: 'Need at least ' },
                            { text: `${getConversionRate(p, resolvedMode)} ${p.unit_type}`, bold: true },
                            { text: ` for 1 ${unitLabel}, only ` },
                            { text: `${remainingBase} ${p.unit_type}`, bold: true },
                            { text: ' available.' }
                        ]
                    }]
                );
            }
            return;
        }

        const requestedAddition = Math.max(1, parseInt(forcedQty, 10) || 1);
        const currentQty = existingIndex !== -1 ? cart[existingIndex].qty : 0;
        let targetQty = currentQty + requestedAddition;

        if (targetQty > maxQty) {
            targetQty = maxQty;
            if (!silent) {
                const rate = getConversionRate(p, resolvedMode);
                showPosPopup(
                    'warning',
                    'Stock Limit Reached',
                    'Requested quantity exceeds available warehouse inventory:',
                    [{
                        badge: 'Stock Cap',
                        badgeClass: 'pill-capped',
                        segments: [
                            { text: p.name, bold: true },
                            { text: ' capped at ' },
                            { text: `${maxQty} ${unitLabel}`, bold: true },
                            { text: ` (${maxQty * rate} of ${remainingBase} ${p.unit_type} available).` }
                        ]
                    }]
                );
            }
        }

        if (existingIndex !== -1) {
            cart[existingIndex].qty = targetQty;
        } else {
            const baseFloor = parseFloat((p.supplier_cost_price * 1.08).toFixed(2));
            const bulkFloor = isBulk ? parseFloat((p.supplier_cost_price * p.bulk_conversion_rate * 1.08).toFixed(2)) : baseFloor;
            const floorPrice = isBulk ? bulkFloor : baseFloor;
            const defaultPrice = isBulk ? parseFloat(p.bulk_selling_price) : parseFloat(p.retail_selling_price);
            const initialPrice = Math.max(isNaN(defaultPrice) ? floorPrice : defaultPrice, floorPrice);

            cart.push({
                id: p.id,
                name: p.name,
                sale_mode: resolvedMode,
                unit_label: unitLabel,
                price: initialPrice,
                min_safe_price: floorPrice,
                qty: targetQty,
                has_bulk: isValidBulkProduct(p)
            });
        }
        updateCartUI();
    }

    function toggleSaleMode(index) {
        let item = cart[index];
        const p = catalog[item.id];
        if (!p || !item.has_bulk) return;

        const remainingBase = getRemainingBaseStock(p, index);

        if (item.sale_mode === 'BASE') {
            const maxBulkQty = getMaxAvailableQty(p, 'BULK', index);
            const conversionRate = getConversionRate(p, 'BULK');
            if (maxBulkQty < 1) {
                showPosPopup(
                    'warning',
                    'Stock Limit Reached',
                    'Cannot switch to bulk unit due to insufficient stock:',
                    [{
                        badge: 'Stock Cap',
                        badgeClass: 'pill-capped',
                        segments: [
                            { text: 'Need at least ' },
                            { text: `${conversionRate} ${p.unit_type}`, bold: true },
                            { text: ` for 1 ${p.bulk_unit_type}, only ` },
                            { text: `${remainingBase} ${p.unit_type}`, bold: true },
                            { text: ' available.' }
                        ]
                    }]
                );
                return;
            }

            item.sale_mode = 'BULK';
            item.unit_label = p.bulk_unit_type;
            item.min_safe_price = parseFloat((p.supplier_cost_price * p.bulk_conversion_rate * 1.08).toFixed(2));
            const parsedBulkPrice = parseFloat(p.bulk_selling_price);
            item.price = Math.max(isNaN(parsedBulkPrice) ? item.min_safe_price : parsedBulkPrice, item.min_safe_price);

            if (item.qty > maxBulkQty) {
                item.qty = maxBulkQty;
                showPosPopup(
                    'warning',
                    'Stock Limit Reached',
                    'Quantity adjusted to match available bulk packs:',
                    [{
                        badge: 'Stock Cap',
                        badgeClass: 'pill-capped',
                        segments: [
                            { text: p.name, bold: true },
                            { text: ' capped at ' },
                            { text: `${maxBulkQty} ${p.bulk_unit_type}`, bold: true },
                            { text: ` (${maxBulkQty * conversionRate} of ${remainingBase} ${p.unit_type} available).` }
                        ]
                    }]
                );
            }
        } else {
            const maxBaseQty = getMaxAvailableQty(p, 'BASE', index);
            item.sale_mode = 'BASE';
            item.unit_label = p.unit_type;
            item.min_safe_price = parseFloat((p.supplier_cost_price * 1.08).toFixed(2));
            const parsedRetailPrice = parseFloat(p.retail_selling_price);
            item.price = Math.max(isNaN(parsedRetailPrice) ? item.min_safe_price : parsedRetailPrice, item.min_safe_price);

            if (item.qty > maxBaseQty && maxBaseQty >= 1) {
                item.qty = maxBaseQty;
                showPosPopup(
                    'warning',
                    'Stock Limit Reached',
                    'Quantity adjusted to match available base stock:',
                    [{
                        badge: 'Stock Cap',
                        badgeClass: 'pill-capped',
                        segments: [
                            { text: p.name, bold: true },
                            { text: ' capped at ' },
                            { text: `${maxBaseQty} ${p.unit_type}`, bold: true },
                            { text: '.' }
                        ]
                    }]
                );
            }
        }
        updateCartUI();
    }

    function updateItemQty(index, newQty) {
        let q = parseInt(newQty, 10);
        const item = cart[index];
        const p = catalog[item.id];
        if (isNaN(q) || q < 1) q = 1;

        if (p) {
            const maxQty = getMaxAvailableQty(p, item.sale_mode, index);
            const conversionRate = getConversionRate(p, item.sale_mode);
            const remainingBase = getRemainingBaseStock(p, index);

            if (maxQty < 1) {
                showPosPopup(
                    'warning',
                    'Stock Limit Reached',
                    'Insufficient warehouse inventory for this item:',
                    [{
                        badge: 'Stock Cap',
                        badgeClass: 'pill-capped',
                        segments: [
                            { text: 'Need at least ' },
                            { text: `${conversionRate} ${p.unit_type}`, bold: true },
                            { text: ` for 1 ${item.unit_label}, only ` },
                            { text: `${remainingBase} ${p.unit_type}`, bold: true },
                            { text: ' available.' }
                        ]
                    }]
                );
                cart.splice(index, 1);
                updateCartUI();
                return;
            }

            if (q > maxQty) {
                q = maxQty;
                showPosPopup(
                    'warning',
                    'Stock Limit Reached',
                    'Requested quantity exceeds available warehouse inventory:',
                    [{
                        badge: 'Stock Cap',
                        badgeClass: 'pill-capped',
                        segments: [
                            { text: p.name, bold: true },
                            { text: ' capped at ' },
                            { text: `${maxQty} ${item.unit_label}`, bold: true },
                            { text: ` (${maxQty * conversionRate} of ${remainingBase} ${p.unit_type} available).` }
                        ]
                    }]
                );
            }
        }

        item.qty = q;
        updateCartUI();
    }

    function updateNegotiatedPrice(index, newPrice) {
        let item = cart[index];
        let p = parseFloat(newPrice);
        if (isNaN(p) || p < item.min_safe_price) {
            showPosPopup(
                'error',
                'Floor Margin Guardrail',
                'Negotiated unit price violates the Cost + 8% minimum lock:',
                [{
                    segments: [
                        { text: 'Cannot bargain ' },
                        { text: `${item.name} (${item.unit_label})`, bold: true },
                        { text: ' below ' },
                        { text: `RM ${item.min_safe_price.toFixed(2)}`, bold: true },
                        { text: '.' }
                    ]
                }]
            );
            item.price = item.min_safe_price;
        } else {
            item.price = p;
        }
        updateCartUI();
    }

    function computePosTotals() {
        let subtotal = 0;
        let taxTotal = 0;

        cart.forEach(item => {
            const lineSubtotal = Number((item.price * item.qty).toFixed(2));
            subtotal += lineSubtotal;
            const p = catalog[item.id];
            if (p && p.sst_type === 'SALES_TAX' && Number(p.sst_rate) > 0) {
                taxTotal += Number((lineSubtotal * (Number(p.sst_rate) / 100)).toFixed(2));
            }
        });

        const availablePts = linkedCustomer ? (parseInt(linkedCustomer.loyalty_points || '0', 10) || 0) : 0;
        const isWalkIn = !linkedCustomer;

        const redeemInput = document.getElementById('redeem_points_input');
        let requestedPts = redeemInput && !isWalkIn ? (parseInt(redeemInput.value || '0', 10) || 0) : 0;
        if (requestedPts < 0 || requestedPts % 100 !== 0 || requestedPts > availablePts) {
            requestedPts = 0;
        }
        const maxSubtotalBlocks = Math.floor(subtotal / 10);
        const usableBlocks = Math.min(Math.floor(requestedPts / 100), maxSubtotalBlocks);
        const discount = Number((usableBlocks * 10).toFixed(2));
        const grandTotal = Number((Math.max(0, subtotal - discount) + taxTotal).toFixed(2));

        return { subtotal, discount, taxTotal, grandTotal };
    }

    function updateCartUI() {
        const container = document.getElementById('cart-items');
        const totalDisplay = document.getElementById('cart-total');

        container.replaceChildren();

        if (cart.length === 0) {
            const emptyWrap = document.createElement('div');
            emptyWrap.className = 'text-center text-muted mt-5 small';

            const emptyIcon = document.createElement('i');
            emptyIcon.className = 'bi bi-cart3 fs-2 d-block mb-2 text-secondary opacity-50';
            emptyWrap.appendChild(emptyIcon);
            emptyWrap.appendChild(document.createTextNode('Cart is empty. Click a product or type what the customer needs in Smart AI Assistant.'));
            container.appendChild(emptyWrap);
        }

        cart.forEach((item, index) => {
            const subtotal = item.price * item.qty;

            const row = document.createElement('div');
            row.className = 'cart-row';

            const topLine = document.createElement('div');
            topLine.className = 'd-flex justify-content-between align-items-center mb-2';

            const titleDiv = document.createElement('div');
            titleDiv.className = 'fw-bold text-truncate small';
            titleDiv.style.maxWidth = '72%';
            titleDiv.appendChild(document.createTextNode(item.name + ' '));

            if (item.has_bulk) {
                const switchBtn = document.createElement('button');
                switchBtn.type = 'button';
                switchBtn.className = 'unit-switch-btn ms-1';
                switchBtn.title = 'Switch Base/Bulk Unit';
                switchBtn.textContent = `⇄ ${item.unit_label}`;
                switchBtn.addEventListener('click', () => toggleSaleMode(index));
                titleDiv.appendChild(switchBtn);
            } else {
                const unitBadge = document.createElement('span');
                unitBadge.className = 'badge bg-light text-secondary border ms-1';
                unitBadge.style.fontSize = '0.68rem';
                unitBadge.textContent = item.unit_label;
                titleDiv.appendChild(unitBadge);
            }

            const priceDiv = document.createElement('div');
            priceDiv.className = 'fw-bold text-primary small';
            priceDiv.textContent = `RM ${subtotal.toFixed(2)}`;

            topLine.appendChild(titleDiv);
            topLine.appendChild(priceDiv);
            row.appendChild(topLine);

            const controlsRow = document.createElement('div');
            controlsRow.className = 'row g-2 align-items-center';

            const qtyCol = document.createElement('div');
            qtyCol.className = 'col-4';
            const qtyFlex = document.createElement('div');
            qtyFlex.className = 'd-flex align-items-center gap-1';
            const qtyLabel = document.createElement('small');
            qtyLabel.className = 'text-muted';
            qtyLabel.style.fontSize = '0.72rem';
            qtyLabel.textContent = 'Qty';
            const qtyInput = document.createElement('input');
            qtyInput.type = 'number';
            qtyInput.className = 'form-control cart-mini-input';
            qtyInput.min = '1';
            qtyInput.value = String(item.qty);
            qtyInput.addEventListener('change', (e) => updateItemQty(index, e.target.value));
            qtyFlex.appendChild(qtyLabel);
            qtyFlex.appendChild(qtyInput);
            qtyCol.appendChild(qtyFlex);

            const priceCol = document.createElement('div');
            priceCol.className = 'col-6';
            const priceFlex = document.createElement('div');
            priceFlex.className = 'd-flex align-items-center gap-1';
            const rmLabel = document.createElement('small');
            rmLabel.className = 'text-muted';
            rmLabel.style.fontSize = '0.72rem';
            rmLabel.title = `Floor: RM ${item.min_safe_price.toFixed(2)}`;
            rmLabel.textContent = 'RM';
            const priceInput = document.createElement('input');
            priceInput.type = 'number';
            priceInput.step = '0.01';
            priceInput.className = 'form-control cart-mini-input';
            priceInput.value = item.price.toFixed(2);
            priceInput.addEventListener('change', (e) => updateNegotiatedPrice(index, e.target.value));
            priceFlex.appendChild(rmLabel);
            priceFlex.appendChild(priceInput);
            priceCol.appendChild(priceFlex);

            const removeCol = document.createElement('div');
            removeCol.className = 'col-2 text-end';
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-sm btn-light border text-danger py-0 px-2';
            removeBtn.title = 'Remove item';
            removeBtn.addEventListener('click', () => removeFromCart(index));
            const removeIcon = document.createElement('i');
            removeIcon.className = 'bi bi-x-lg';
            removeIcon.style.fontSize = '0.72rem';
            removeBtn.appendChild(removeIcon);
            removeCol.appendChild(removeBtn);

            controlsRow.appendChild(qtyCol);
            controlsRow.appendChild(priceCol);
            controlsRow.appendChild(removeCol);
            row.appendChild(controlsRow);

            const floorSmall = document.createElement('small');
            floorSmall.className = 'text-muted d-block mt-1';
            floorSmall.style.fontSize = '0.7rem';
            floorSmall.textContent = `Floor Lock: RM ${item.min_safe_price.toFixed(2)} / ${item.unit_label}`;
            row.appendChild(floorSmall);

            container.appendChild(row);
        });

        const totals = computePosTotals();
        document.getElementById('cart-subtotal').textContent = 'RM ' + totals.subtotal.toFixed(2);

        const discountRow = document.getElementById('cart-discount-row');
        document.getElementById('cart-discount').textContent = '-RM ' + totals.discount.toFixed(2);
        discountRow.classList.toggle('d-none', totals.discount <= 0);

        const taxRow = document.getElementById('cart-tax-row');
        document.getElementById('cart-tax').textContent = '+RM ' + totals.taxTotal.toFixed(2);
        taxRow.classList.toggle('d-none', totals.taxTotal <= 0);

        totalDisplay.textContent = 'RM ' + totals.grandTotal.toFixed(2);
        document.getElementById('cart_data_input').value = JSON.stringify(cart);
        updateCreditBanner(totals.grandTotal);
    }

    function updateCreditBanner(currentTotal = null) {
        if (currentTotal === null) {
            currentTotal = computePosTotals().grandTotal;
        }

        const paymentStatus = document.getElementById('payment_status_select').value;
        const banner = document.getElementById('credit_banner');
        const checkoutBtn = document.getElementById('btn_checkout');
        const loyaltyBox = document.getElementById('loyalty_redeem_box');
        const redeemInput = document.getElementById('redeem_points_input');
        const pointsLabel = document.getElementById('available_points_label');

        const isWalkIn = !linkedCustomer;
        const pts = linkedCustomer ? (parseInt(linkedCustomer.loyalty_points || '0', 10) || 0) : 0;

        if (loyaltyBox) {
            if (!isWalkIn) {
                loyaltyBox.classList.remove('d-none');
                pointsLabel.textContent = `${pts} pts (Max RM ${(Math.floor(pts / 100) * 10).toFixed(2)})`;
                redeemInput.max = pts;
            } else {
                loyaltyBox.classList.add('d-none');
                redeemInput.value = 0;
            }
        }

        if (isWalkIn) {
            banner.className = 'small mt-1 d-none';
            checkoutBtn.disabled = (paymentStatus === 'CREDIT_HUTANG');
            if (paymentStatus === 'CREDIT_HUTANG') {
                banner.className = 'small mt-2 p-2 rounded-3 bg-danger bg-opacity-10 text-danger fw-bold';
                banner.textContent = 'BLOCKED: Walk-in buyers cannot take Credit Term (Hutang). Link a registered Contractor.';
            }
            return;
        }

        const limit = Number(linkedCustomer.credit_limit || 0);
        const debt = Number(linkedCustomer.current_debt || 0);
        const available = limit - debt;

        if (paymentStatus === 'CREDIT_HUTANG') {
            if (linkedCustomer.customer_type !== 'CONTRACTOR') {
                banner.className = 'small mt-2 p-2 rounded-3 bg-danger bg-opacity-10 text-danger fw-bold';
                banner.textContent = 'BLOCKED: Credit Term (Hutang) is only available for Contractor accounts.';
                checkoutBtn.disabled = true;
            } else if (currentTotal > available) {
                banner.className = 'small mt-2 p-2 rounded-3 bg-danger bg-opacity-10 text-danger fw-bold';
                banner.textContent = `HUTANG LIMIT EXCEEDED! Remaining Credit: RM ${available.toFixed(2)} | Order: RM ${currentTotal.toFixed(2)}`;
                checkoutBtn.disabled = true;
            } else {
                banner.className = 'small mt-2 p-2 rounded-3 bg-warning bg-opacity-15 text-dark fw-semibold';
                banner.textContent = `Hutang Approved. Available Credit After Order: RM ${(available - currentTotal).toFixed(2)}`;
                checkoutBtn.disabled = false;
            }
        } else {
            banner.className = 'small mt-2 p-2 rounded-3 bg-info bg-opacity-10 text-primary fw-medium';
            banner.textContent = `Current Debt: RM ${debt.toFixed(2)} / Limit: RM ${limit.toFixed(2)}`;
            checkoutBtn.disabled = false;
        }
    }

    function toggleDeliveryAddress() {
        const type = document.getElementById('delivery_type_select').value;
        const addrInput = document.getElementById('delivery_address_input');
        if (type === 'SITE_DELIVERY') {
            addrInput.classList.remove('d-none');
            addrInput.required = true;
        } else {
            addrInput.classList.add('d-none');
            addrInput.required = false;
        }
    }

    async function parseContractorOrder() {
        const input = document.getElementById('ai_order_input');
        const text = input.value.trim();

        if (!text) {
            showPosPopup(
                'warning',
                'Empty Request',
                'Nothing to check yet:',
                ['Please paste a customer or WhatsApp item list first.']
            );
            return;
        }

        setAiButtonState(true);

        try {
            const res = await fetch("{{ route('pos.parse.ai') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ raw_text: text })
            });

            let data = null;
            try {
                data = await res.json();
            } catch (_) {
                data = null;
            }

            if (res.ok && data && data.status === 'success' && Array.isArray(data.items)) {
                const addedItems = [];
                const stockAdjustments = [];
                const rawUnavailable = Array.isArray(data.unavailable_items)
                    ? data.unavailable_items
                    : (Array.isArray(data.unmatched) ? data.unmatched : []);
                const unavailableItems = rawUnavailable.map(u => String(u)).filter(s => s.trim() !== '');

                data.items.forEach(parsed => {
                    const p = catalog[parsed.product_id];
                    if (!p) return;

                    const saleMode = (parsed.sale_mode === 'BULK' && isValidBulkProduct(p)) ? 'BULK' : 'BASE';
                    const unitLabel = saleMode === 'BULK' ? p.bulk_unit_type : p.unit_type;
                    const conversionRate = getConversionRate(p, saleMode);
                    const existingIndex = cart.findIndex(item => item.id === p.id && item.sale_mode === saleMode);
                    const existingQty = existingIndex !== -1 ? cart[existingIndex].qty : 0;
                    const remainingBase = getRemainingBaseStock(p, existingIndex);
                    const maxTotalQty = getMaxAvailableQty(p, saleMode, existingIndex);
                    const maxAddable = Math.max(0, maxTotalQty - existingQty);

                    const requestedQty = Math.max(1, parseInt(parsed.qty, 10) || 1);
                    let finalQty = requestedQty;

                    if (requestedQty > maxAddable) {
                        finalQty = maxAddable;
                        if (maxAddable > 0) {
                            stockAdjustments.push(`${p.name} adjusted to ${maxAddable} ${unitLabel} (${maxAddable * conversionRate} of ${remainingBase} ${p.unit_type} in stock).`);
                        }
                    }

                    if (finalQty > 0) {
                        addToCart(parseInt(parsed.product_id, 10), finalQty, saleMode, true);
                        addedItems.push({
                            name: p.name,
                            qty: finalQty,
                            unitLabel
                        });
                    } else {
                        unavailableItems.push(`${p.name} (out of stock)`);
                    }
                });

                showAiAssistantResultModal({
                    addedItems,
                    stockAdjustments,
                    unavailableItems
                });

                if (addedItems.length > 0) {
                    document.getElementById('raw_ai_prompt_input').value = text;
                }
            } else {
                const reason = (data && data.message && res.status < 500)
                    ? `${data.message} Please add items manually from the catalog.`
                    : 'AI service is temporarily unavailable — please add items manually from the catalog.';
                showAiAssistantResultModal({ errorReason: reason });
            }
        } catch (err) {
            showAiAssistantResultModal({
                errorReason: 'Could not reach the AI service right now. Please check your connection or add items manually from the catalog.'
            });
        }

        setAiButtonState(false);
    }

    function validateCheckout() {
        if (cart.length === 0) {
            showPosPopup(
                'error',
                'Cart is Empty',
                'Cannot complete checkout:',
                ['Please click a product card or use Smart AI Order Parser before checking out.']
            );
            return false;
        }

        const belowFloorItems = cart.filter(item => {
            const linePrice = Number(parseFloat(item.price).toFixed(2));
            const floorPrice = Number(parseFloat(item.min_safe_price).toFixed(2));
            return isNaN(linePrice) || linePrice < floorPrice;
        });

        if (belowFloorItems.length > 0) {
            showPosPopup(
                'error',
                'Floor Margin Guardrail',
                'Unit selling price cannot be below Cost + 8%:',
                belowFloorItems.map(item => ({
                    badge: 'Below Floor',
                    badgeClass: 'pill-missing',
                    segments: [
                        { text: item.name, bold: true },
                        { text: ` (${item.unit_label}) must be at least RM ${item.min_safe_price.toFixed(2)}.` }
                    ]
                }))
            );
            return false;
        }

        return true;
    }

    function removeFromCart(index) {
        cart.splice(index, 1);
        updateCartUI();
    }

    function clearCart() {
        cart = [];
        document.getElementById('raw_ai_prompt_input').value = '';
        updateCartUI();
    }
</script>
@endsection