<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SME Hardware Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-ice: #E9F1FA;
            --bg-panel: #F5F8FC;
            --surface-white: #FFFFFF;
            --royal-blue: #1D4ED8;
            --royal-navy: #1E3A8A;
            --sky-accent: #38BDF8;
            --sky-soft: #E0F2FE;
            --text-main: #0F172A;
            --text-muted: #94A3B8;
            --text-secondary: #64748B;
            --border-soft: #EEF2F6;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-ice);
            color: var(--text-main);
            min-height: 100vh;
            padding: 1.25rem;
            overflow-x: clip;
        }

        /* Outer App Shell */
        .app-shell {
            background-color: var(--bg-panel);
            border-radius: 28px;
            min-height: calc(100vh - 2.5rem);
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.06);
            display: flex;
            overflow: clip;
            border: 4px solid rgba(255, 255, 255, 0.65);
        }

        /* Clean Labelled Left Sidebar */
        .app-sidebar {
            width: 236px;
            background-color: var(--surface-white);
            display: flex;
            flex-direction: column;
            padding: 1.5rem 1rem;
            flex-shrink: 0;
            border-right: 1px solid var(--border-soft);
        }

        @media (min-width: 992px) {
            .app-sidebar {
                position: sticky;
                top: 0;
                height: 100vh;
                align-self: flex-start;
            }
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.55rem 0.75rem;
            border-radius: 16px;
            background-color: #F8FAFC;
            color: var(--text-main);
            text-decoration: none;
            margin-bottom: 1rem;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        .sidebar-scroll {
            flex: 1 1 auto;
            overflow-y: auto;
            min-height: 0;
            padding-right: 0.15rem;
        }

        .sidebar-brand-icon {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .sidebar-heading {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-muted);
            padding: 0 0.75rem;
            margin: 1rem 0 0.45rem;
        }

        .sidebar-nav {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }

        .sidebar-link,
        #mobileMenu .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            padding: 0.62rem 0.85rem;
            border-radius: 13px;
            color: var(--text-secondary);
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
        }

        .sidebar-link-main {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            min-width: 0;
        }

        .sidebar-link i,
        #mobileMenu .nav-link i {
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .sidebar-link:hover,
        .sidebar-link:focus-visible,
        #mobileMenu .nav-link:hover,
        #mobileMenu .nav-link:focus-visible {
            color: var(--royal-blue);
            background-color: #EFF6FF;
        }

        .sidebar-link:focus-visible,
        #mobileMenu .nav-link:focus-visible {
            outline: 2px solid var(--sky-accent);
            outline-offset: 2px;
        }

        .sidebar-link:active,
        #mobileMenu .nav-link:active {
            background-color: #DBEAFE;
            color: var(--royal-navy);
        }

        .sidebar-link.active,
        #mobileMenu .nav-link.active {
            color: #FFFFFF;
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.22);
        }

        .sidebar-link.active:hover,
        .sidebar-link.active:focus-visible,
        .sidebar-link.active:active,
        #mobileMenu .nav-link.active:hover,
        #mobileMenu .nav-link.active:focus-visible,
        #mobileMenu .nav-link.active:active {
            color: #FFFFFF;
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }

        .mobile-menu-toggle {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            color: var(--text-main);
            border-radius: 12px;
            padding: 0.35rem 0.6rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease, transform 0.12s ease;
        }

        .mobile-menu-toggle:hover {
            background-color: #EFF6FF;
            border-color: #93C5FD;
            color: var(--royal-blue);
        }

        .mobile-menu-toggle:focus-visible {
            background-color: #EFF6FF;
            border-color: var(--royal-blue);
            color: var(--royal-blue);
            outline: none;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.35);
        }

        .mobile-menu-toggle:active {
            background-color: #DBEAFE;
            border-color: var(--royal-blue);
            color: var(--royal-navy);
            transform: scale(0.96);
        }

        #mobileMenu .btn-close.mobile-menu-close {
            width: 2rem;
            height: 2rem;
            padding: 0.45rem;
            border-radius: 10px;
            border: 1px solid transparent;
            opacity: 0.72;
            transition: background-color 0.18s ease, border-color 0.18s ease, opacity 0.18s ease, box-shadow 0.18s ease, transform 0.12s ease;
        }

        #mobileMenu .btn-close.mobile-menu-close:hover {
            background-color: #EFF6FF;
            border-color: #BFDBFE;
            opacity: 1;
        }

        #mobileMenu .btn-close.mobile-menu-close:focus-visible {
            background-color: #EFF6FF;
            border-color: var(--royal-blue);
            opacity: 1;
            outline: none;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.35);
        }

        #mobileMenu .btn-close.mobile-menu-close:active {
            background-color: #DBEAFE;
            border-color: var(--royal-blue);
            opacity: 1;
            transform: scale(0.95);
        }

        .sidebar-footer {
            border-top: 1px solid var(--border-soft);
            padding-top: 1rem;
            margin-top: 0.75rem;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        /* Soft Floating Cards & Global Overrides */
        .card {
            background-color: var(--surface-white);
            border: none;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.025);
        }

        .card-header {
            background-color: transparent;
            border-bottom: 1px solid var(--border-soft);
            padding: 1.25rem 1.5rem;
            font-weight: 700;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Soft Inputs */
        .form-control, .form-select {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 0.65rem 1rem;
            font-size: 0.88rem;
            color: var(--text-main);
            box-shadow: none !important;
        }

        .form-control:focus, .form-select:focus {
            background-color: #FFFFFF;
            border-color: var(--sky-accent);
        }

        /* Tables (for other modules) */
        .table thead th {
            background-color: #F8FAFC;
            color: var(--text-muted);
            font-size: 0.74rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border: none;
            padding: 0.85rem 1.15rem;
        }

        .table tbody td {
            padding: 0.95rem 1.15rem;
            border-bottom: 1px solid var(--border-soft);
            vertical-align: middle;
            font-size: 0.88rem;
        }

        /* Buttons */
        .btn {
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.86rem;
            padding: 0.55rem 1.15rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
            border: none;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .btn-sky {
            background-color: #60A5FA;
            color: #FFFFFF;
            border: none;
        }

        .btn-sky:hover {
            background-color: #3B82F6;
            color: #FFFFFF;
        }

        @media (max-width: 991.98px) {
            body { padding: 0; }
            .app-shell { border-radius: 0; border: none; min-height: 100vh; flex-direction: column; }
        }
    </style>
</head>
<body>

@php
    $isOwnerUser = Auth::user() && Auth::user()->role === 'OWNER';
    $sidebarPendingClaims = (int) ($pendingBuyerClaimsCount ?? 0);
    $ordersModuleActive = request()->routeIs('orders.*')
        || request()->routeIs('invoice.*')
        || request()->routeIs('customers.einvoice-requests.*')
        || request()->routeIs('consolidation.*');
    $customersModuleActive = request()->routeIs('customers.index')
        || request()->routeIs('customers.report');
    $inventoryModuleActive = request()->routeIs('products.*');
    $settingsModuleActive = request()->routeIs('settings.supplier.*')
        || request()->routeIs('staff.*');
@endphp

<div class="app-shell">
    <!-- Consolidated Left Navigation Sidebar -->
    <aside class="app-sidebar d-none d-lg-flex d-print-none" aria-label="Primary Sidebar">
        <a href="{{ $isOwnerUser ? route('dashboard') : route('pos') }}" class="sidebar-brand" title="SME Hardware Hub">
            <span class="sidebar-brand-icon">
                <i class="bi bi-grid-fill"></i>
            </span>
            <div class="min-w-0">
                <div class="fw-bold text-truncate" style="font-size: 0.88rem;">SME Hardware Hub</div>
                <small class="text-muted d-block text-truncate" style="font-size: 0.7rem;">
                    {{ Auth::user()->name ?? 'Terminal' }} • {{ Auth::user()->role ?? 'STAFF' }}
                </small>
            </div>
        </a>

        <div class="sidebar-scroll">
            <div class="sidebar-heading">Daily Operations</div>
            <ul class="sidebar-nav">
                @if($isOwnerUser)
                <li>
                    <a href="{{ route('dashboard') }}"
                       class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                       title="Owner Dashboard">
                        <span class="sidebar-link-main">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </span>
                    </a>
                </li>
                @endif

                <li>
                    <a href="{{ route('pos') }}"
                       class="sidebar-link {{ request()->routeIs('pos') ? 'active' : '' }}"
                       title="POS Counter">
                        <span class="sidebar-link-main">
                            <i class="bi bi-shop"></i>
                            <span>POS Counter</span>
                        </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('orders.index') }}"
                       class="sidebar-link {{ $ordersModuleActive ? 'active' : '' }}"
                       title="E-Invoices & Orders">
                        <span class="sidebar-link-main">
                            <i class="bi bi-receipt"></i>
                            <span>E-Invoices &amp; Orders</span>
                        </span>
                        @if($sidebarPendingClaims > 0)
                            <span class="badge rounded-pill {{ $ordersModuleActive ? 'bg-white text-primary' : 'bg-warning text-dark' }}">
                                {{ $sidebarPendingClaims }}
                            </span>
                        @endif
                    </a>
                </li>

                <li>
                    <a href="{{ route('customers.index') }}"
                       class="sidebar-link {{ $customersModuleActive ? 'active' : '' }}"
                       title="Customers & Contractors">
                        <span class="sidebar-link-main">
                            <i class="bi bi-people"></i>
                            <span>Customers</span>
                        </span>
                    </a>
                </li>

                @if(! $isOwnerUser)
                <li>
                    <a href="{{ route('products.index') }}"
                       class="sidebar-link {{ $inventoryModuleActive ? 'active' : '' }}"
                       title="Product Catalog (Read-Only)">
                        <span class="sidebar-link-main">
                            <i class="bi bi-box-seam"></i>
                            <span>Product Catalog</span>
                        </span>
                    </a>
                </li>
                @endif
            </ul>

            @if($isOwnerUser)
            <div class="sidebar-heading">Admin &amp; Compliance</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="{{ route('products.index') }}"
                       class="sidebar-link {{ $inventoryModuleActive ? 'active' : '' }}"
                       title="Inventory & Valuation">
                        <span class="sidebar-link-main">
                            <i class="bi bi-box-seam"></i>
                            <span>Inventory</span>
                        </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('settings.supplier.edit') }}"
                       class="sidebar-link {{ $settingsModuleActive ? 'active' : '' }}"
                       title="Settings & Staff">
                        <span class="sidebar-link-main">
                            <i class="bi bi-sliders"></i>
                            <span>Settings &amp; Staff</span>
                        </span>
                    </a>
                </li>
            </ul>
            @endif
        </div>

        <div class="sidebar-footer">
            <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-light border text-dark fw-semibold w-100 d-flex align-items-center justify-content-between" title="My Profile">
                <span class="text-truncate"><i class="bi bi-person-circle text-primary me-1"></i> {{ Auth::user()->name ?? 'Account' }}</span>
                <small class="text-muted flex-shrink-0 ms-1">My Profile</small>
            </a>
            <a href="{{ route('pos') }}" class="btn btn-sm btn-light border text-primary fw-semibold w-100" title="New POS Sale">
                <i class="bi bi-plus-lg me-1"></i> New POS Sale
            </a>
            <button type="button" class="btn btn-sm btn-light border text-danger fw-semibold w-100" title="Sign Out" data-bs-toggle="modal" data-bs-target="#logoutConfirmModal">
                <i class="bi bi-box-arrow-right me-1"></i> Sign Out
            </button>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-grow-1 d-flex flex-column min-w-0" style="overflow-x: clip;">
        <!-- Sticky Mobile & Tablet Top Bar (< 992px) -->
        <div class="d-flex d-lg-none sticky-top justify-content-between align-items-center bg-white px-3 py-2 border-bottom shadow-sm d-print-none">
            <a href="{{ $isOwnerUser ? route('dashboard') : route('pos') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark fw-bold">
                <i class="bi bi-grid-fill text-primary"></i>
                <span>SME Hardware Hub</span>
            </a>
            <button type="button" class="btn btn-sm mobile-menu-toggle" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-label="Open Navigation Menu" title="Open Navigation Menu">
                <i class="bi bi-list fs-5"></i>
            </button>
        </div>

        <main class="flex-grow-1 p-3 p-lg-4 min-w-0" style="overflow-x: clip;">
            @yield('content')
        </main>
    </div>
</div>

<!-- Mobile Offcanvas -->
<div class="offcanvas offcanvas-start d-print-none" tabindex="-1" id="mobileMenu">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold">SME Hardware Hub</h6>
        <button type="button" class="btn-close mobile-menu-close" data-bs-dismiss="offcanvas" aria-label="Close Navigation Menu"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between">
        <div>
            <div class="sidebar-heading mt-0">Daily Operations</div>
            <ul class="nav flex-column gap-1 mb-3">
                @if($isOwnerUser)
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </span>
                    </a>
                </li>
                @endif
                <li class="nav-item">
                    <a href="{{ route('pos') }}" class="nav-link sidebar-link {{ request()->routeIs('pos') ? 'active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="bi bi-shop"></i>
                            <span>POS Counter</span>
                        </span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('orders.index') }}" class="nav-link sidebar-link {{ $ordersModuleActive ? 'active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="bi bi-receipt"></i>
                            <span>E-Invoices &amp; Orders</span>
                        </span>
                        @if($sidebarPendingClaims > 0)
                            <span class="badge rounded-pill {{ $ordersModuleActive ? 'bg-white text-primary' : 'bg-warning text-dark' }}">
                                {{ $sidebarPendingClaims }}
                            </span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('customers.index') }}" class="nav-link sidebar-link {{ $customersModuleActive ? 'active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="bi bi-people"></i>
                            <span>Customers</span>
                        </span>
                    </a>
                </li>
                @if(! $isOwnerUser)
                <li class="nav-item">
                    <a href="{{ route('products.index') }}" class="nav-link sidebar-link {{ $inventoryModuleActive ? 'active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="bi bi-box-seam"></i>
                            <span>Product Catalog</span>
                        </span>
                    </a>
                </li>
                @endif
            </ul>

            @if($isOwnerUser)
            <div class="sidebar-heading">Admin &amp; Compliance</div>
            <ul class="nav flex-column gap-1">
                <li class="nav-item">
                    <a href="{{ route('products.index') }}" class="nav-link sidebar-link {{ $inventoryModuleActive ? 'active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="bi bi-box-seam"></i>
                            <span>Inventory</span>
                        </span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('settings.supplier.edit') }}" class="nav-link sidebar-link {{ $settingsModuleActive ? 'active' : '' }}">
                        <span class="sidebar-link-main">
                            <i class="bi bi-sliders"></i>
                            <span>Settings &amp; Staff</span>
                        </span>
                    </a>
                </li>
            </ul>
            @endif
        </div>

        <div class="border-top pt-3 d-flex flex-column gap-2">
            <a href="{{ route('profile.edit') }}" class="btn btn-light border text-dark w-100 fw-semibold">
                <i class="bi bi-person-circle text-primary me-2"></i>My Profile ({{ Auth::user()->name ?? 'Account' }})
            </a>
            <button type="button" class="btn btn-light border text-danger w-100 fw-semibold" data-bs-toggle="modal" data-bs-target="#logoutConfirmModal">
                <i class="bi bi-box-arrow-right me-2"></i>Sign Out
            </button>
        </div>
    </div>
</div>

<!-- Double-Confirmation Logout Modal -->
<div class="modal fade d-print-none" id="logoutConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content border-0 shadow" style="border-radius: 22px;">
            <div class="modal-body p-4 text-center">
                <div id="logout-icon-badge" class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                     style="width: 56px; height: 56px; background-color: #FEF3C7; color: #D97706; font-size: 1.5rem;">
                    <i id="logout-modal-icon" class="bi bi-box-arrow-right"></i>
                </div>

                <h6 class="fw-bold mb-1" id="logout-modal-title">Sign Out of Terminal?</h6>
                <p class="text-muted small mb-4" id="logout-modal-desc">
                    Are you sure you want to sign out of <strong>{{ Auth::user()->name ?? 'your account' }}</strong>?
                </p>

                <!-- Step 2 Warning Box (Hidden until Step 1 is clicked) -->
                <div id="logout-step2-alert" class="p-2 px-3 mb-3 rounded-3 text-danger small fw-semibold d-none" style="background-color: #FEE2E2;">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Final Check: Any unsaved POS cart items will be cleared. Confirm sign out?
                </div>

                <form method="POST" action="{{ route('logout') }}" id="logout-form">
                    @csrf
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-light border flex-grow-1" data-bs-dismiss="modal">Cancel</button>

                        <!-- Step 1 Button -->
                        <button type="button" id="btn-logout-step1" class="btn btn-primary flex-grow-1 fw-bold" onclick="triggerSecondLogoutConfirm()">
                            Proceed to Sign Out
                        </button>

                        <!-- Step 2 Final Submit Button -->
                        <button type="submit" id="btn-logout-step2" class="btn btn-danger flex-grow-1 fw-bold d-none">
                            Yes, Sign Out Now
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Unified Action Confirmation Modal -->
<div class="modal fade d-print-none" id="appConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content border-0 shadow" style="border-radius: 22px;">
            <div class="modal-body p-4 text-center">
                <div id="appConfirmIconBadge" class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                     style="width: 56px; height: 56px; background-color: #FEE2E2; color: #DC2626; font-size: 1.5rem;">
                    <i id="appConfirmIcon" class="bi bi-exclamation-triangle-fill"></i>
                </div>

                <h6 class="fw-bold mb-1" id="appConfirmModalTitle">Confirm Action</h6>
                <p class="text-muted small mb-4" id="appConfirmModalMessage">Are you sure you want to continue?</p>

                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-light border flex-grow-1" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="appConfirmProceedBtn" class="btn btn-danger flex-grow-1 fw-bold">Confirm</button>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $feedbackSuccess = session('success');
    $feedbackError = session('error');
    $feedbackType = $feedbackError ? 'error' : ($feedbackSuccess ? 'success' : null);
    $feedbackMessage = $feedbackError ?: $feedbackSuccess;
@endphp

@if($feedbackType && is_string($feedbackMessage) && trim($feedbackMessage) !== '')
<!-- Unified Action Feedback Modal -->
<div class="modal fade d-print-none" id="appFeedbackModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content border-0 shadow" style="border-radius: 22px;">
            <div class="modal-body p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                     style="width: 56px; height: 56px; font-size: 1.65rem; {{ $feedbackType === 'error' ? 'background-color: #FEE2E2; color: #DC2626;' : 'background-color: #DCFCE7; color: #16A34A;' }}">
                    <i class="bi {{ $feedbackType === 'error' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' }}"></i>
                </div>

                <h6 class="fw-bold mb-1" id="appFeedbackModalTitle">
                    {{ $feedbackType === 'error' ? 'Action Blocked' : 'Action Successful' }}
                </h6>
                <p class="text-muted small mb-4" id="appFeedbackModalMessage">{{ $feedbackMessage }}</p>

                <button type="button"
                        class="btn {{ $feedbackType === 'error' ? 'btn-danger' : 'btn-primary' }} fw-bold px-4 w-100"
                        data-bs-dismiss="modal">
                    OK
                </button>
            </div>
        </div>
    </div>
</div>
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function triggerSecondLogoutConfirm() {
        document.getElementById('logout-modal-title').innerText = 'Final Confirmation';
        document.getElementById('logout-icon-badge').style.backgroundColor = '#FEE2E2';
        document.getElementById('logout-icon-badge').style.color = '#DC2626';
        document.getElementById('logout-modal-icon').className = 'bi bi-shield-exclamation';
        document.getElementById('logout-step2-alert').classList.remove('d-none');
        document.getElementById('btn-logout-step1').classList.add('d-none');
        document.getElementById('btn-logout-step2').classList.remove('d-none');
    }

    // Reset modal back to Step 1 whenever it is closed or cancelled
    document.getElementById('logoutConfirmModal')?.addEventListener('hidden.bs.modal', function () {
        document.getElementById('logout-modal-title').innerText = 'Sign Out of Terminal?';
        document.getElementById('logout-icon-badge').style.backgroundColor = '#FEF3C7';
        document.getElementById('logout-icon-badge').style.color = '#D97706';
        document.getElementById('logout-modal-icon').className = 'bi bi-box-arrow-right';
        document.getElementById('logout-step2-alert').classList.add('d-none');
        document.getElementById('btn-logout-step1').classList.remove('d-none');
        document.getElementById('btn-logout-step2').classList.add('d-none');
    });

    (function () {
        const confirmModalEl = document.getElementById('appConfirmModal');
        const confirmTitleEl = document.getElementById('appConfirmModalTitle');
        const confirmMessageEl = document.getElementById('appConfirmModalMessage');
        const confirmProceedBtn = document.getElementById('appConfirmProceedBtn');
        const confirmBadgeEl = document.getElementById('appConfirmIconBadge');
        const confirmIconEl = document.getElementById('appConfirmIcon');

        let pendingConfirmForm = null;

        const variantStyles = {
            danger: {
                badgeBg: '#FEE2E2',
                badgeColor: '#DC2626',
                iconClass: 'bi bi-exclamation-triangle-fill',
                btnClass: 'btn btn-danger flex-grow-1 fw-bold',
            },
            warning: {
                badgeBg: '#FEF3C7',
                badgeColor: '#D97706',
                iconClass: 'bi bi-exclamation-circle-fill',
                btnClass: 'btn btn-warning text-dark flex-grow-1 fw-bold',
            },
            primary: {
                badgeBg: '#DBEAFE',
                badgeColor: '#1D4ED8',
                iconClass: 'bi bi-question-circle-fill',
                btnClass: 'btn btn-primary flex-grow-1 fw-bold',
            },
        };

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-message')) {
                return;
            }

            if (form.dataset.confirmBypassed === '1') {
                return;
            }

            if (!confirmModalEl || typeof bootstrap === 'undefined') {
                return;
            }

            event.preventDefault();
            pendingConfirmForm = form;

            const title = form.getAttribute('data-confirm-title') || 'Confirm Action';
            const message = form.getAttribute('data-confirm-message') || 'Are you sure you want to continue?';
            const buttonLabel = form.getAttribute('data-confirm-button') || 'Confirm';
            const variantKey = form.getAttribute('data-confirm-variant') || 'danger';
            const style = variantStyles[variantKey] || variantStyles.danger;

            if (confirmTitleEl) {
                confirmTitleEl.textContent = title;
            }
            if (confirmMessageEl) {
                confirmMessageEl.textContent = message;
            }
            if (confirmProceedBtn) {
                confirmProceedBtn.textContent = buttonLabel;
                confirmProceedBtn.className = style.btnClass;
            }
            if (confirmBadgeEl) {
                confirmBadgeEl.style.backgroundColor = style.badgeBg;
                confirmBadgeEl.style.color = style.badgeColor;
            }
            if (confirmIconEl) {
                confirmIconEl.className = style.iconClass;
            }

            bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
        });

        confirmProceedBtn?.addEventListener('click', function () {
            if (!pendingConfirmForm) {
                return;
            }

            const formToSubmit = pendingConfirmForm;
            pendingConfirmForm = null;
            formToSubmit.dataset.confirmBypassed = '1';

            bootstrap.Modal.getOrCreateInstance(confirmModalEl).hide();
            HTMLFormElement.prototype.submit.call(formToSubmit);
        });

        confirmModalEl?.addEventListener('hidden.bs.modal', function () {
            pendingConfirmForm = null;
        });

        document.addEventListener('DOMContentLoaded', function () {
            const feedbackModalEl = document.getElementById('appFeedbackModal');
            if (feedbackModalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(feedbackModalEl).show();
            }
        });
    })();
</script>
</body>
</html>