<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $supplier->company_name }} — Customer Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-ice: #E9F1FA;
            --bg-panel: #F5F8FC;
            --surface-white: #FFFFFF;
            --royal-navy: #1E3A8A;
            --royal-blue: #2563EB;
            --sky-accent: #38BDF8;
            --sky-soft: #EFF6FF;
            --text-main: #0F172A;
            --text-secondary: #64748B;
            --border-soft: #E2E8F0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-ice);
            color: var(--text-main);
            overflow-x: clip;
        }

        #sec-promos,
        #sec-catalog,
        #sec-member,
        #sec-store {
            scroll-margin-top: 150px;
        }

        .royal-gradient {
            background: linear-gradient(135deg, var(--royal-navy) 0%, var(--royal-blue) 100%);
            color: #FFFFFF;
        }

        .portal-navbar {
            background-color: var(--surface-white);
            border-bottom: 1px solid var(--border-soft);
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        }

        .brand-badge-icon {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--royal-navy) 0%, var(--royal-blue) 100%);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.22);
        }

        .portal-search-wrap {
            position: relative;
        }

        .portal-search-input {
            background-color: #F8FAFC;
            border: 1px solid var(--border-soft);
            border-radius: 999px;
            padding: 0.6rem 3rem 0.6rem 1.15rem;
            font-size: 0.85rem;
            color: var(--text-main);
        }

        .portal-search-input:focus {
            background-color: #FFFFFF;
            border-color: var(--royal-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .portal-search-icon-btn {
            position: absolute;
            top: 50%;
            right: 6px;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, var(--royal-navy) 0%, var(--royal-blue) 100%);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-royal {
            background: linear-gradient(135deg, var(--royal-navy) 0%, var(--royal-blue) 100%);
            color: #FFFFFF;
            border: none;
            font-weight: 700;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.22);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .btn-royal:hover,
        .btn-royal:focus {
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.28);
        }

        .btn-soft-blue {
            background-color: var(--sky-soft);
            color: #1D4ED8;
            border: 1px solid #BFDBFE;
            font-weight: 700;
        }

        .btn-soft-blue:hover {
            background-color: #DBEAFE;
            color: var(--royal-navy);
        }

        .portal-subnav {
            display: flex;
            gap: 0.4rem;
            overflow-x: auto;
            white-space: nowrap;
            padding-top: 0.65rem;
            border-top: 1px solid #F1F5F9;
        }

        .portal-subnav-link {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-secondary);
            text-decoration: none;
            padding: 0.4rem 0.9rem;
            border-radius: 999px;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .portal-subnav-link:hover,
        .portal-subnav-link.active {
            background-color: var(--sky-soft);
            color: #1D4ED8;
        }

        .hero-carousel-shell {
            border-radius: 26px;
            overflow: hidden;
            border: 4px solid #FFFFFF;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
        }

        .hero-slide-panel {
            min-height: 290px;
            padding: 2.25rem 3.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #FFFFFF;
        }

        .hero-bg-1 {
            background: linear-gradient(125deg, #991B1B 0%, #B91C1C 55%, #DC2626 100%);
        }

        .hero-bg-2 {
            background: linear-gradient(125deg, #1E40AF 0%, #2563EB 60%, #60A5FA 100%);
        }

        .btn-hero-slate {
            background-color: #FEF08A;
            color: #7F1D1D;
            border: none;
            font-weight: 800;
        }

        .btn-hero-slate:hover,
        .btn-hero-slate:focus {
            background-color: #FEF9C3;
            color: #7F1D1D;
        }

        .hero-promo-badge-wrap {
            background: transparent;
            border: none;
            color: #FEF08A;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .hero-promo-badge-wrap svg {
            width: 176px;
            height: 176px;
        }

        .hero-loyalty-icon-wrap {
            background: transparent;
            border: none;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .hero-loyalty-icon-wrap svg {
            width: 184px;
            height: 184px;
        }

        @media (max-width: 767.98px) {
            .hero-promo-badge-wrap svg,
            .hero-loyalty-icon-wrap svg {
                width: 108px;
                height: 108px;
            }
        }

        .surface-card {
            background-color: var(--surface-white);
            border: 1px solid var(--border-soft);
            border-radius: 22px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.045);
        }

        .shortcut-tile {
            background-color: var(--surface-white);
            border: 1px solid var(--border-soft);
            border-radius: 20px;
            padding: 1rem 0.75rem;
            text-decoration: none;
            color: var(--text-main);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.55rem;
            transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .shortcut-tile:hover {
            transform: translateY(-2px);
            border-color: #60A5FA;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.08);
            color: var(--royal-navy);
        }

        .shortcut-icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .dept-pill {
            background-color: #FFFFFF;
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            padding: 0.75rem 1rem;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-main);
            transition: all 0.15s ease;
            cursor: pointer;
        }

        .dept-pill:hover {
            border-color: #93C5FD;
            background-color: #F8FAFC;
        }

        .dept-pill.active {
            border: 2px solid var(--royal-blue);
            background-color: var(--sky-soft);
            color: var(--royal-navy);
        }

        .product-thumb-box {
            height: 148px;
            border-radius: 16px;
            background-color: #F5F8FC;
            border: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 0.75rem;
        }

        .product-thumb-box img {
            max-height: 100%;
            max-width: 100%;
            object-fit: contain;
        }

        .member-spotlight-card {
            border-radius: 26px;
            overflow: hidden;
            border: 4px solid #FFFFFF;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.07);
        }

        .digital-member-card {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 20px;
            padding: 1.35rem;
            backdrop-filter: blur(6px);
        }

        .voucher-tier-box {
            border-radius: 14px;
            padding: 0.8rem 0.5rem;
            text-align: center;
            border: 1px solid var(--border-soft);
            background-color: #F8FAFC;
            color: #94A3B8;
            transition: all 0.15s ease;
        }

        .voucher-tier-box.unlocked {
            background-color: var(--sky-soft);
            border-color: #60A5FA;
            color: var(--royal-navy);
        }

        .portal-input {
            background-color: #F8FAFC;
            border: 1px solid var(--border-soft);
            border-radius: 12px;
            padding: 0.65rem 0.9rem;
            font-size: 0.86rem;
        }

        .portal-input:focus {
            background-color: #FFFFFF;
            border-color: var(--royal-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
    </style>
</head>
<body>

    <!-- Sticky White Retail Navbar -->
    <header class="portal-navbar sticky-top">
        <div class="container py-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <!-- Brand -->
                <a href="{{ route('portal.home') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <span class="brand-badge-icon">
                        <i class="bi bi-grid-fill"></i>
                    </span>
                    <div class="fw-extrabold text-uppercase lh-sm" style="color: var(--royal-navy); font-size: 0.98rem; font-weight: 800;">
                        {{ $supplier->company_name }}
                    </div>
                </a>

                <!-- Center Product Search -->
                <div class="flex-grow-1" style="min-width: 220px; max-width: 420px;">
                    <div class="portal-search-wrap">
                        <input type="search" id="portalSearchInput" class="form-control portal-search-input" placeholder="Search cement, PVC pipes, paint, tools...">
                        <button type="button" id="portalSearchBtn" class="portal-search-icon-btn" aria-label="Search Products">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>

                <!-- Right CTAs -->
                <div class="d-flex align-items-center gap-2">
                    <a href="#sec-member" class="btn btn-sm btn-soft-blue rounded-pill px-3 py-2 d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-award-fill"></i> My Points
                    </a>
                    @auth
                        <a href="{{ auth()->user()->role === 'OWNER' ? route('dashboard') : route('pos') }}" class="btn btn-sm btn-royal rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-speedometer2"></i> {{ auth()->user()->role === 'OWNER' ? 'Dashboard' : 'Go to POS' }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-sm btn-royal rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-box-arrow-in-right"></i> Staff Login
                        </a>
                    @endauth
                </div>
            </div>

            <!-- Retail Sub-Navigation Strip -->
            <nav class="portal-subnav mt-2" aria-label="Portal Navigation">
                <a href="{{ route('portal.about') }}" class="portal-subnav-link">About Us</a>
                <a href="#sec-promos" class="portal-subnav-link active">Promotions</a>
                <a href="#sec-catalog" class="portal-subnav-link">Product Catalog</a>
                <a href="#sec-member" class="portal-subnav-link">Loyalty Rewards</a>
                <a href="#sec-store" class="portal-subnav-link">Store Location &amp; Info</a>
            </nav>
        </div>
    </header>

    <main class="container py-4 py-md-5">

        <!-- 1. HERO BANNER CAROUSEL -->
        <section class="mb-4">
            <div id="portalHeroCarousel" class="carousel slide hero-carousel-shell" data-bs-ride="carousel" data-bs-interval="6000">
                <div class="carousel-indicators">
                    <button type="button" data-bs-target="#portalHeroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                    <button type="button" data-bs-target="#portalHeroCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
                </div>

                <div class="carousel-inner">
                    <div class="carousel-item active">
                        <div class="hero-slide-panel hero-bg-1">
                            <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-4 my-auto">
                                <div style="max-width: 620px;">
                                    <span class="badge rounded-pill px-3 py-2 mb-3 fw-bold" style="background: rgba(254, 240, 138, 0.2); color: #FEF9C3; border: 1px solid rgba(254, 240, 138, 0.4);">
                                        SPECIAL PROMOTIONS · BUY MORE, SAVE MORE
                                    </span>
                                    <h1 class="fw-bold mb-2" style="font-size: clamp(1.45rem, 3vw, 2.25rem); font-weight: 800; color: #FEF08A;">
                                        Save More With Our Special Bundle Promotions!
                                    </h1>
                                    <p class="mb-4" style="font-size: 0.92rem; color: #FFFBEB;">
                                        Enjoy automatic savings when buying cement, bricks, PVC pipes, and building materials in bulk at {{ $supplier->company_name }}.
                                    </p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="#sec-promos" class="btn btn-hero-slate rounded-pill px-4 py-2">
                                            View Promotions <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                                <div class="hero-promo-badge-wrap me-md-4" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z" />
                                        <line x1="15" y1="9" x2="9" y2="15" />
                                        <circle cx="9.25" cy="9.25" r="1.35" />
                                        <circle cx="14.75" cy="14.75" r="1.35" />
                                    </svg>
                                </div>
                            </div>
                            <small class="mt-3" style="color: #FEF9C3;">
                                Promotional prices are synced directly from our active store inventory.
                            </small>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="hero-slide-panel hero-bg-2">
                            <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-4 my-auto">
                                <div style="max-width: 620px;">
                                    <span class="badge rounded-pill bg-white bg-opacity-25 text-white px-3 py-2 mb-3 fw-bold">
                                        MEMBER LOYALTY CLUB · REWARDS
                                    </span>
                                    <h2 class="fw-bold mb-2" style="font-size: clamp(1.45rem, 3vw, 2.25rem); font-weight: 800;">
                                        Spend RM 10 = 1 Point · Redeem RM {{ number_format($rmPerBlock, 2) }} Rebate!
                                    </h2>
                                    <p class="text-white text-opacity-90 mb-4" style="font-size: 0.92rem;">
                                        Every purchase automatically earns loyalty points. Check your points balance and cash rebates ready to redeem at our POS counter.
                                    </p>
                                    <a href="#sec-member" class="btn rounded-pill px-4 py-2 fw-bold" style="background-color: #FFFFFF; color: #1E40AF;">
                                        Check My Member Card <i class="bi bi-award-fill ms-1"></i>
                                    </a>
                                </div>
                                <div class="hero-loyalty-icon-wrap me-md-4" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="34" y1="3" x2="34" y2="7" />
                                        <line x1="19" y1="9" x2="22" y2="12" />
                                        <line x1="49" y1="9" x2="46" y2="12" />
                                        <line x1="13" y1="24" x2="17" y2="24" />
                                        <line x1="51" y1="24" x2="55" y2="24" />
                                        <circle cx="34" cy="24" r="13" />
                                        <circle cx="34" cy="24" r="9.2" />
                                        <polygon points="34,18.6 35.5,22.1 39.2,22.4 36.4,24.8 37.3,28.4 34,26.5 30.7,28.4 31.6,24.8 28.8,22.4 32.5,22.1" />
                                        <path d="M9 44.5l4.2-2.2a2.2 2.2 0 0 1 3 .9l6.3 12.2a2.2 2.2 0 0 1-.9 3l-4.2 2.2a2.2 2.2 0 0 1-3-.9L8.1 47.5a2.2 2.2 0 0 1 .9-3Z" />
                                        <path d="M16.5 44.5c3-2.8 6.8-4.5 11.2-4.5 3.2 0 5.4 1.4 8.5 1.4h4.2a3.3 3.3 0 0 1 0 6.6H30" />
                                        <path d="M40.5 45.8l9.8-6.4a3.4 3.4 0 0 1 4.8 1 3.4 3.4 0 0 1-.9 4.7l-13.2 9.4a7.5 7.5 0 0 1-4.4 1.4H24.2a8 8 0 0 0-3.7.9" />
                                    </svg>
                                </div>
                            </div>
                            <small class="mt-3" style="color: #E2E8F0;">
                                Every {{ $pointsPerBlock }} points can be redeemed for RM {{ number_format($rmPerBlock, 2) }} off at the counter.
                            </small>
                        </div>
                    </div>
                </div>

                <button class="carousel-control-prev" type="button" data-bs-target="#portalHeroCarousel" data-bs-slide="prev" style="width: 48px;">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#portalHeroCarousel" data-bs-slide="next" style="width: 48px;">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </section>

        <!-- 2. QUICK-ACCESS ICON SHORTCUTS -->
        <section class="mb-5">
            <div class="row row-cols-2 row-cols-md-5 g-3">
                <div class="col">
                    <a href="{{ route('portal.about') }}" class="shortcut-tile h-100">
                        <span class="shortcut-icon" style="background: #EEF2FF; color: #1E3A8A;"><i class="bi bi-building-fill"></i></span>
                        <span class="fw-bold text-center" style="font-size: 0.8rem;">About Us</span>
                    </a>
                </div>
                <div class="col">
                    <a href="#sec-promos" class="shortcut-tile h-100">
                        <span class="shortcut-icon" style="background: #EFF6FF; color: #1D4ED8;"><i class="bi bi-tags-fill"></i></span>
                        <span class="fw-bold text-center" style="font-size: 0.8rem;">Promotions</span>
                    </a>
                </div>
                <div class="col">
                    <a href="#sec-catalog" class="shortcut-tile h-100">
                        <span class="shortcut-icon" style="background: #E0F2FE; color: #0284C7;"><i class="bi bi-box-seam-fill"></i></span>
                        <span class="fw-bold text-center" style="font-size: 0.8rem;">Product Catalog</span>
                    </a>
                </div>
                <div class="col">
                    <a href="#sec-member" class="shortcut-tile h-100">
                        <span class="shortcut-icon" style="background: #EFF6FF; color: #2563EB;"><i class="bi bi-gift-fill"></i></span>
                        <span class="fw-bold text-center" style="font-size: 0.8rem;">Points &amp; Vouchers</span>
                    </a>
                </div>
                <div class="col col-12 col-md">
                    <a href="#sec-store" class="shortcut-tile h-100">
                        <span class="shortcut-icon" style="background: #E0F2FE; color: #1E3A8A;"><i class="bi bi-geo-alt-fill"></i></span>
                        <span class="fw-bold text-center" style="font-size: 0.8rem;">Store Location</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- 3. SPECIAL PROMOTIONS (Auto-computed from bulk_selling_price — 0 DB changes!) -->
        <section id="sec-promos" class="mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <span class="text-uppercase fw-bold" style="color: var(--royal-blue); font-size: 0.75rem; letter-spacing: 0.05em;">
                        Featured Offers
                    </span>
                    <h2 class="fw-bold mb-0" style="font-size: 1.35rem; font-weight: 800;">Special Promotions (Buy More, Save More)</h2>
                </div>
            </div>

            @if ($bulkPromos->isEmpty())
                <div class="surface-card p-4 text-center text-secondary small">
                    No active promotions at the moment. Please browse our product catalog below.
                </div>
            @else
                <div class="row g-3">
                    @foreach ($bulkPromos as $promo)
                        @php
                            /** @var \App\Models\Product $item */
                            $item = $promo['product'];
                            $isLowStock = (int) $item->stock_quantity <= (int) $item->low_stock_threshold;
                        @endphp
                        <div class="col-12 col-sm-6 col-lg-4">
                            <div class="surface-card h-100 d-flex flex-column justify-content-between overflow-hidden">
                                <div class="p-3 p-md-4">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                        <span class="badge rounded-pill royal-gradient px-3 py-2 fw-bold">
                                            SAVE RM {{ number_format($promo['savings_rm'], 2) }} ({{ $promo['savings_pct'] }}%)
                                        </span>
                                        <span class="small fw-bold {{ $isLowStock ? 'text-warning' : 'text-success' }}">
                                            {{ $isLowStock ? 'Low Stock' : 'In Stock' }}
                                        </span>
                                    </div>

                                    <div class="product-thumb-box mb-3">
                                        <img src="{{ $item->display_image_url }}" alt="{{ $item->name }}" loading="lazy">
                                    </div>

                                    <div class="small text-secondary fw-semibold mb-1">{{ $item->category ?? 'Hardware' }}</div>
                                    <h3 class="fw-bold mb-1" style="font-size: 0.98rem;">{{ $item->name }}</h3>
                                    <p class="small text-secondary mb-0">
                                        1 {{ $item->bulk_unit_type }} ({{ (int) $item->bulk_conversion_rate }} {{ $item->unit_type }}) ·
                                        Retail: RM {{ number_format((float) $item->retail_selling_price, 2) }}/{{ strtolower((string) $item->unit_type) }}
                                    </p>
                                </div>

                                <div class="px-3 px-md-4 py-3 d-flex justify-content-between align-items-center" style="background: #F8FAFC; border-top: 1px solid #EEF2F6;">
                                    <div>
                                        <span class="fw-bold" style="color: var(--royal-blue); font-size: 1.15rem; font-weight: 800;">
                                            RM {{ number_format($promo['bulk_price'], 2) }}
                                        </span>
                                        <span class="text-decoration-line-through text-secondary small ms-1">
                                            RM {{ number_format($promo['regular_bulk_total'], 2) }}
                                        </span>
                                    </div>
                                    <span class="badge rounded-3 bg-white border text-primary fw-bold px-2 py-1">
                                        +{{ $promo['bulk_points'] }} pts
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- 4. HARDWARE CATEGORIES & PRODUCT CATALOG -->
        <section id="sec-catalog" class="mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <span class="text-uppercase fw-bold" style="color: var(--royal-blue); font-size: 0.75rem; letter-spacing: 0.05em;">
                        Live Store Catalog
                    </span>
                    <h2 class="fw-bold mb-0" style="font-size: 1.35rem; font-weight: 800;">Hardware Categories &amp; Product Catalog</h2>
                </div>
            </div>

            <!-- Department Filter Pills -->
            <div class="d-flex flex-wrap gap-2 mb-4" id="categoryFilterBar">
                <button type="button" class="dept-pill active" data-category="ALL">
                    <i class="bi bi-grid-1x2-fill me-1"></i> All Categories
                </button>
                @foreach ($categories as $category)
                    <button type="button" class="dept-pill" data-category="{{ strtolower($category) }}">
                        {{ $category }}
                    </button>
                @endforeach
            </div>

            @if ($products->isEmpty())
                <div class="surface-card p-4 text-center text-secondary small">
                    No active products available in the catalog at the moment.
                </div>
            @else
                <div class="row g-3" id="catalogProductGrid">
                    @foreach ($products as $product)
                        @php
                            $stockQty = (int) $product->stock_quantity;
                            $isLow = $stockQty <= (int) $product->low_stock_threshold;
                            $retailPoints = (int) floor(max(0, (float) $product->retail_selling_price) / 10);
                        @endphp
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3 catalog-product-col"
                             data-category="{{ strtolower((string) ($product->category ?? '')) }}"
                             data-search="{{ strtolower($product->name.' '.($product->category ?? '').' '.($product->sku ?? '')) }}">
                            <div class="surface-card h-100 d-flex flex-column justify-content-between overflow-hidden">
                                <div class="p-3">
                                    <div class="d-flex justify-content-between align-items-center gap-1 mb-2">
                                        <span class="badge rounded-pill" style="background: #EFF6FF; color: #1D4ED8; font-size: 0.7rem;">
                                            {{ $product->category ?? 'Hardware' }}
                                        </span>
                                        <span class="fw-bold {{ $stockQty <= 0 ? 'text-danger' : ($isLow ? 'text-warning' : 'text-success') }}" style="font-size: 0.72rem;">
                                            {{ $stockQty <= 0 ? 'Out of Stock' : ($isLow ? 'Low Stock' : 'In Stock') }}
                                        </span>
                                    </div>

                                    <div class="product-thumb-box mb-2" style="height: 120px;">
                                        <img src="{{ $product->display_image_url }}" alt="{{ $product->name }}" loading="lazy">
                                    </div>

                                    <div class="fw-bold mb-1" style="font-size: 0.88rem; line-height: 1.35;">
                                        {{ $product->name }}
                                    </div>
                                    <div class="text-secondary" style="font-size: 0.74rem;">
                                        Unit: {{ $product->unit_type }}
                                        @if ($product->bulk_unit_type && (int) $product->bulk_conversion_rate > 1 && (float) $product->bulk_selling_price > 0)
                                            · {{ $product->bulk_unit_type }}: RM {{ number_format((float) $product->bulk_selling_price, 2) }}
                                        @endif
                                    </div>
                                </div>

                                <div class="px-3 py-2 d-flex justify-content-between align-items-center" style="background: #F8FAFC; border-top: 1px solid #EEF2F6;">
                                    <div>
                                        <span class="fw-bold" style="color: var(--royal-blue); font-size: 0.98rem;">
                                            RM {{ number_format((float) $product->retail_selling_price, 2) }}
                                        </span>
                                        <span class="text-secondary" style="font-size: 0.7rem;">
                                            /{{ strtolower((string) $product->unit_type) }}
                                        </span>
                                    </div>
                                    @if ($retailPoints > 0)
                                        <span class="badge bg-white border text-primary" style="font-size: 0.7rem;">
                                            +{{ $retailPoints }} pts
                                        </span>
                                    @else
                                        <span class="badge bg-white border text-secondary fw-semibold" style="font-size: 0.68rem;">
                                            1 pt / RM 10
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div id="catalogEmptyState" class="surface-card p-4 text-center text-secondary small mt-3 d-none">
                    No products found matching your search or selected category.
                </div>
            @endif
        </section>

        <!-- 5. MEMBER LOYALTY REWARDS HUB (POINTS & VOUCHER CHECKER) -->
        <section id="sec-member" class="mb-5">
            @php
                $flashedResult = session('loyalty_result');
                $flashedError = session('loyalty_error');
            @endphp
            <div class="member-spotlight-card bg-white">
                <div class="row g-0">
                    <!-- Left Royal Blue Digital Member Card -->
                    <div class="col-lg-6 royal-gradient p-4 p-md-5 d-flex flex-column justify-content-between gap-4">
                        <div>
                            <span class="badge rounded-pill bg-white bg-opacity-25 text-white px-3 py-2 mb-3 fw-bold">
                                MEMBER LOYALTY CLUB
                            </span>
                            <h2 class="fw-bold mb-2 text-white" style="font-size: 1.5rem; font-weight: 800;">
                                Check Your Loyalty Points &amp; Cash Vouchers
                            </h2>
                            <p class="text-white text-opacity-90 small mb-0">
                                View your digital member card, accumulated points balance, and cash rebates ready to redeem at our POS counter.
                            </p>
                        </div>

                        <div class="digital-member-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <div id="mcTier" class="text-uppercase text-white text-opacity-75 fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.06em;">
                                        {{ $flashedResult['tier_label'] ?? 'DIGITAL MEMBER CARD' }}
                                    </div>
                                    <div id="mcName" class="fw-bold fs-5 text-white">
                                        {{ $flashedResult['customer_name'] ?? 'Enter Member Details →' }}
                                    </div>
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <div class="rounded-3 p-3" style="background: rgba(255, 255, 255, 0.14);">
                                        <div class="text-white text-opacity-75" style="font-size: 0.72rem;">Points Balance</div>
                                        <div class="fw-bold fs-4 text-white">
                                            <span id="mcPoints">{{ $flashedResult['loyalty_points'] ?? 0 }}</span>
                                            <small class="fs-6 fw-semibold">pts</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="rounded-3 p-3" style="background: rgba(255, 255, 255, 0.14);">
                                        <div class="text-white text-opacity-75" style="font-size: 0.72rem;">Redeemable Rebate</div>
                                        <div class="fw-bold fs-4 text-white">
                                            RM <span id="mcRebate">{{ $flashedResult['redeemable_rm'] ?? '0.00' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div class="d-flex justify-content-between text-white text-opacity-90 mb-1" style="font-size: 0.76rem;">
                                    <span>Progress to next +RM {{ number_format($rmPerBlock, 2) }}</span>
                                    <strong id="mcProgressLabel">{{ $flashedResult['remainder_points'] ?? 0 }} / {{ $pointsPerBlock }} pts</strong>
                                </div>
                                <div class="progress rounded-pill" style="height: 9px; background: rgba(255, 255, 255, 0.25);">
                                    <div id="mcProgressBar" class="progress-bar bg-white rounded-pill" role="progressbar"
                                         style="width: {{ $flashedResult['remainder_points'] ?? 0 }}%;"></div>
                                </div>
                                <div id="mcNextHint" class="text-white text-opacity-75 mt-2" style="font-size: 0.74rem;">
                                    @if ($flashedResult)
                                        Need {{ $flashedResult['points_to_next_block'] }} more points (spend RM {{ $flashedResult['spend_to_next_block_rm'] }}) to unlock your next RM {{ number_format($rmPerBlock, 2) }} rebate.
                                    @else
                                        Earn 1 point per RM 10 spent · Redeem in multiples of {{ $pointsPerBlock }} points at checkout.
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right White Form + Vouchers -->
                    <div class="col-lg-6 p-4 p-md-5 d-flex flex-column justify-content-between gap-4">
                        <div>
                            <h3 class="fw-bold mb-1" style="font-size: 1.1rem; font-weight: 800;">Check Your Points Balance</h3>
                            <p class="text-secondary small mb-3">
                                Enter your <strong>Registered Phone Number</strong> and <strong>Trade Code</strong> from your Digital Trade Pass (e.g. <code>CON-002</code>).
                            </p>

                            <form id="loyaltyCheckForm" method="POST" action="{{ route('portal.check-points') }}" class="row g-3">
                                @csrf
                                <div class="col-sm-6">
                                    <label for="loyaltyPhone" class="form-label small fw-bold text-secondary mb-1">Phone Number</label>
                                    <input type="text" id="loyaltyPhone" name="phone" class="form-control portal-input" placeholder="e.g. 012-6112233" value="{{ old('phone') }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="loyaltyCode" class="form-label small fw-bold text-secondary mb-1">Member Trade Code</label>
                                    <input type="text" id="loyaltyCode" name="trade_code" class="form-control portal-input font-monospace text-uppercase" placeholder="e.g. CON-002" value="{{ old('trade_code') }}" required>
                                </div>
                                <div class="col-12">
                                    <button type="submit" id="loyaltySubmitBtn" class="btn btn-royal w-100 rounded-3 py-2">
                                        <i class="bi bi-search me-1"></i> Check My Points &amp; Vouchers
                                    </button>
                                </div>
                            </form>

                            <div id="loyaltyErrorBox" class="alert alert-danger border-0 rounded-3 py-2 px-3 small fw-semibold mt-3 mb-0 {{ $flashedError ? '' : 'd-none' }}">
                                {{ $flashedError }}
                            </div>

                            <div class="mt-4 pt-3 border-top">
                                <div class="fw-bold small mb-2">Redeemable Cash Vouchers at POS Counter</div>
                                <div class="row g-2">
                                    @foreach ([100 => 'RM 10', 200 => 'RM 20', 300 => 'RM 30'] as $ptsReq => $rmLabel)
                                        @php
                                            $isUnlocked = $flashedResult && ((int) $flashedResult['loyalty_points'] >= $ptsReq);
                                        @endphp
                                        <div class="col-4">
                                            <div class="voucher-tier-box {{ $isUnlocked ? 'unlocked' : '' }}" data-voucher-pts="{{ $ptsReq }}">
                                                <div class="fw-bold">{{ $rmLabel }}</div>
                                                <div style="font-size: 0.74rem;">{{ $ptsReq }} pts</div>
                                                <div class="voucher-status fw-bold mt-1" style="font-size: 0.7rem;">
                                                    {{ $isUnlocked ? 'Ready to Redeem' : 'Locked' }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="rounded-3 px-3 py-2 small text-secondary" style="background: #F8FAFC; border: 1px solid #EEF2F6;">
                            <i class="bi bi-shield-lock-fill text-primary me-1"></i>
                            Privacy protected: Only member name, points balance &amp; rebates are shown. Credit balance, credit limit &amp; TIN remain hidden on the public portal.
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- 6. FULL-WIDTH FOOTER STORE INFO -->
    @include('portal.partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            // 1. Safe Catalog Search & Category Filter (no innerHTML mutation)
            const searchInput = document.getElementById('portalSearchInput');
            const searchBtn = document.getElementById('portalSearchBtn');
            const filterBtns = document.querySelectorAll('#categoryFilterBar .dept-pill');
            const productCols = document.querySelectorAll('.catalog-product-col');
            const countBadge = document.getElementById('catalogCountBadge');
            const emptyState = document.getElementById('catalogEmptyState');

            let selectedCategory = 'ALL';

            function applyCatalogFilter() {
                const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
                let visibleCount = 0;

                productCols.forEach((col) => {
                    const colCat = col.getAttribute('data-category') || '';
                    const colSearch = col.getAttribute('data-search') || '';
                    const matchesCategory = selectedCategory === 'ALL' || colCat === selectedCategory;
                    const matchesSearch = query === '' || colSearch.includes(query);

                    const show = matchesCategory && matchesSearch;
                    col.classList.toggle('d-none', !show);
                    if (show) {
                        visibleCount += 1;
                    }
                });

                if (countBadge) {
                    countBadge.textContent = 'Showing ' + String(visibleCount) + ' active products';
                }
                if (emptyState) {
                    emptyState.classList.toggle('d-none', visibleCount > 0);
                }
            }

            filterBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    selectedCategory = btn.getAttribute('data-category') || 'ALL';
                    filterBtns.forEach((item) => item.classList.remove('active'));
                    btn.classList.add('active');
                    applyCatalogFilter();
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', applyCatalogFilter);
            }

            if (searchBtn) {
                searchBtn.addEventListener('click', () => {
                    applyCatalogFilter();
                    const catalogSection = document.getElementById('sec-catalog');
                    if (catalogSection) {
                        catalogSection.scrollIntoView({ behavior: 'smooth' });
                    }
                });
            }

            // 2. Smooth AJAX Loyalty Points Lookup (strictly textContent, zero innerHTML)
            const loyaltyForm = document.getElementById('loyaltyCheckForm');
            const loyaltyErrorBox = document.getElementById('loyaltyErrorBox');
            const loyaltySubmitBtn = document.getElementById('loyaltySubmitBtn');
            const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');

            if (loyaltyForm) {
                loyaltyForm.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    const phone = (document.getElementById('loyaltyPhone')?.value || '').trim();
                    const tradeCode = (document.getElementById('loyaltyCode')?.value || '').trim();

                    if (loyaltyErrorBox) {
                        loyaltyErrorBox.classList.add('d-none');
                        loyaltyErrorBox.textContent = '';
                    }

                    if (loyaltySubmitBtn) {
                        loyaltySubmitBtn.disabled = true;
                    }

                    try {
                        const response = await fetch(loyaltyForm.action, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : ''
                            },
                            body: JSON.stringify({
                                phone: phone,
                                trade_code: tradeCode
                            })
                        });

                        const data = await response.json();

                        if (!response.ok || !data.found) {
                            if (loyaltyErrorBox) {
                                loyaltyErrorBox.textContent = data.message || 'No matching record found. Please try again.';
                                loyaltyErrorBox.classList.remove('d-none');
                            }
                            return;
                        }

                        const points = Number(data.loyalty_points || 0);
                        const remainder = Number(data.remainder_points || 0);

                        const setText = (id, text) => {
                            const el = document.getElementById(id);
                            if (el) {
                                el.textContent = String(text);
                            }
                        };

                        setText('mcTier', data.tier_label || 'CONTRACTOR MEMBER');
                        setText('mcName', data.customer_name || '-');
                        setText('mcPoints', points);
                        setText('mcRebate', data.redeemable_rm || '0.00');
                        setText('mcProgressLabel', String(remainder) + ' / {{ $pointsPerBlock }} pts');
                        setText(
                            'mcNextHint',
                            'Need ' + String(data.points_to_next_block) + ' more points (spend RM ' + String(data.spend_to_next_block_rm) + ') to unlock your next RM {{ number_format($rmPerBlock, 2) }} rebate.'
                        );

                        const progressBar = document.getElementById('mcProgressBar');
                        if (progressBar) {
                            progressBar.style.width = String(Math.min(100, Math.max(0, remainder))) + '%';
                        }

                        document.querySelectorAll('[data-voucher-pts]').forEach((box) => {
                            const reqPts = Number(box.getAttribute('data-voucher-pts') || 0);
                            const unlocked = points >= reqPts;
                            box.classList.toggle('unlocked', unlocked);
                            const statusEl = box.querySelector('.voucher-status');
                            if (statusEl) {
                                statusEl.textContent = unlocked ? 'Ready to Redeem' : 'Locked';
                            }
                        });
                    } catch (err) {
                        if (loyaltyErrorBox) {
                            loyaltyErrorBox.textContent = 'Connection error. Please try again shortly.';
                            loyaltyErrorBox.classList.remove('d-none');
                        }
                    } finally {
                        if (loyaltySubmitBtn) {
                            loyaltySubmitBtn.disabled = false;
                        }
                    }
                });
            }

            // 3. Scroll-Spy for Sticky Sub-Navigation Pills
            const subnavLinks = Array.from(document.querySelectorAll('.portal-subnav-link'));
            const headerEl = document.querySelector('.portal-navbar');
            const trackedSections = subnavLinks
                .map((link) => {
                    const href = link.getAttribute('href') || '';
                    if (!href.startsWith('#')) {
                        return null;
                    }
                    const target = document.querySelector(href);

                    return target ? { id: href, link: link, target: target } : null;
                })
                .filter(Boolean);

            function setActiveSubnav(activeId) {
                trackedSections.forEach((entry) => {
                    const isActive = entry.id === activeId;
                    entry.link.classList.toggle('active', isActive);
                });
            }

            function syncSubnavOnScroll() {
                if (trackedSections.length === 0) {
                    return;
                }

                const atBottom = (window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 24);
                if (atBottom) {
                    setActiveSubnav(trackedSections[trackedSections.length - 1].id);
                    return;
                }

                const navHeight = headerEl ? headerEl.getBoundingClientRect().height : 120;
                const threshold = navHeight + 56;
                let currentId = trackedSections[0].id;

                trackedSections.forEach((entry) => {
                    if (entry.target.getBoundingClientRect().top <= threshold) {
                        currentId = entry.id;
                    }
                });

                setActiveSubnav(currentId);
            }

            let scrollTicking = false;
            window.addEventListener('scroll', () => {
                if (!scrollTicking) {
                    scrollTicking = true;
                    window.requestAnimationFrame(() => {
                        syncSubnavOnScroll();
                        scrollTicking = false;
                    });
                }
            }, { passive: true });

            subnavLinks.forEach((link) => {
                link.addEventListener('click', () => {
                    const href = link.getAttribute('href') || '';
                    if (href.startsWith('#')) {
                        setActiveSubnav(href);
                    }
                });
            });

            syncSubnavOnScroll();
        })();
    </script>
</body>
</html>
