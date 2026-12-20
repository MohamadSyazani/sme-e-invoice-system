<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | {{ $supplier->company_name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-ice: #E9F1FA;
            --surface-white: #FFFFFF;
            --royal-navy: #1E3A8A;
            --royal-blue: #2563EB;
            --sky-soft: #EFF6FF;
            --text-main: #0F172A;
            --text-secondary: #64748B;
            --border-soft: #E2E8F0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-ice);
            color: var(--text-main);
            overflow-x: clip;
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

        .about-hero {
            background: linear-gradient(125deg, #1E3A8A 0%, #1D4ED8 58%, #38BDF8 100%);
            color: #FFFFFF;
            border-radius: 26px;
            border: 4px solid #FFFFFF;
            padding: 2.5rem 2.25rem;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
        }

        .surface-card {
            background-color: var(--surface-white);
            border: 1px solid var(--border-soft);
            border-radius: 22px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.045);
        }

        .profile-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.72rem 0;
            border-bottom: 1px solid #F1F5F9;
            font-size: 0.86rem;
        }

        .profile-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .expertise-item {
            background-color: #F8FAFC;
            border: 1px solid var(--border-soft);
            border-radius: 18px;
            padding: 1.25rem;
            height: 100%;
        }

        .expertise-icon {
            width: 42px;
            height: 42px;
            border-radius: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            margin-bottom: 0.75rem;
        }

        .trust-stat-tile {
            background-color: #F5F8FC;
            border: 1px solid var(--border-soft);
            border-radius: 18px;
            padding: 1.15rem;
            height: 100%;
        }

        .testimonial-card {
            background-color: #F8FAFC;
            border: 1px solid var(--border-soft);
            border-radius: 18px;
            padding: 1.25rem;
            height: 100%;
        }

        .cta-banner {
            background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
            color: #FFFFFF;
            border-radius: 24px;
            border: 4px solid #FFFFFF;
            padding: 2.25rem 2rem;
            box-shadow: 0 16px 36px rgba(37, 99, 235, 0.16);
        }

    </style>
</head>
<body>

    <!-- Sticky White Navbar -->
    <header class="portal-navbar sticky-top">
        <div class="container py-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <a href="{{ route('portal.home') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <span class="brand-badge-icon">
                        <i class="bi bi-grid-fill"></i>
                    </span>
                    <div class="fw-extrabold text-uppercase lh-sm" style="color: var(--royal-navy); font-size: 0.98rem; font-weight: 800;">
                        {{ $supplier->company_name }}
                    </div>
                </a>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('portal.home') }}" class="btn btn-sm btn-soft-blue rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1">
                        <i class="bi bi-arrow-left"></i> Back to Home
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
        </div>
    </header>

    <main class="container py-4 py-md-5">

        <!-- 1. HERO BANNER -->
        <section class="about-hero mb-5">
            <div style="max-width: 740px;">
                <h1 class="fw-bold mb-2" style="font-size: clamp(1.55rem, 3vw, 2.35rem); font-weight: 800;">
                    {{ $supplier->company_name }}
                </h1>
                <p class="text-white text-opacity-90 mb-0" style="font-size: 0.96rem;">
                    We supply reliable hardware and construction materials to local homeowners, renovators, and trade contractors. With clear bulk pricing and digital LHDN MyInvois billing, we help customers avoid long counter queues and lost paper receipts.
                </p>
            </div>
        </section>

        <!-- 2. OFFICIAL BUSINESS INFORMATION (Mandatory & Trust-Building) -->
        <section class="surface-card p-4 p-md-5 mb-5">
            <span class="text-uppercase fw-bold" style="color: var(--royal-blue); font-size: 0.74rem; letter-spacing: 0.05em;">
                Official Business Registration
            </span>
            <h2 class="fw-bold mb-4 mt-1" style="font-size: 1.3rem; font-weight: 800;">Company Information</h2>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="profile-row">
                        <span class="text-secondary">Full Registered Name (SSM)</span>
                        <span class="fw-bold text-end">{{ $supplier->company_name }}</span>
                    </div>
                    <div class="profile-row">
                        <span class="text-secondary">SSM / BRN Registration No.</span>
                        <span class="fw-semibold font-monospace text-end">{{ $supplier->brn_ssm ?? '-' }}</span>
                    </div>
                    @if (! empty($supplier->sst_reg_no))
                        <div class="profile-row">
                            <span class="text-secondary">SST Registration No.</span>
                            <span class="fw-semibold font-monospace text-end">{{ $supplier->sst_reg_no }}</span>
                        </div>
                    @endif
                    <div class="profile-row">
                        <span class="text-secondary">MSIC Business Code</span>
                        <span class="fw-semibold font-monospace text-end">{{ $supplier->msic_code ?? '47520' }}</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="profile-row">
                        <span class="text-secondary">Business Address</span>
                        <span class="fw-semibold text-end" style="max-width: 65%;">
                            {{ $supplier->address }}, {{ $supplier->postcode }} {{ $supplier->city }}, {{ $stateName }}
                        </span>
                    </div>
                    <div class="profile-row">
                        <span class="text-secondary">Service Area</span>
                        <span class="fw-semibold text-end">Operating in {{ $stateName }}, serving local &amp; regional contractors</span>
                    </div>
                    <div class="profile-row">
                        <span class="text-secondary">Contact Phone</span>
                        <span class="fw-semibold text-end">{{ $supplier->phone ?? '-' }}</span>
                    </div>
                    <div class="profile-row">
                        <span class="text-secondary">Official Email</span>
                        <span class="fw-semibold text-end">{{ $supplier->email ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. BUSINESS INTRODUCTION: WHAT WE SOLVE, OUR STORY & CORE OFFERINGS -->
        <section class="surface-card p-4 p-md-5 mb-5">
            <div class="row g-4 mb-4 pb-4 border-bottom">
                <div class="col-lg-6">
                    <span class="text-uppercase fw-bold" style="color: var(--royal-blue); font-size: 0.74rem; letter-spacing: 0.05em;">
                        Who We Serve &amp; What We Solve
                    </span>
                    <h2 class="fw-bold mb-2 mt-1" style="font-size: 1.25rem; font-weight: 800;">Built for Everyday Builders &amp; Contractors</h2>
                    <p class="small text-secondary mb-0" style="line-height: 1.7;">
                        Contractors and homeowners often waste valuable project time waiting at busy hardware counters or chasing missing paper receipts for tax claims. {{ $supplier->company_name }} solves this with transparent retail and bulk pricing, real-time stock readiness, and instant digital LHDN e-invoices sent directly to Telegram.
                    </p>
                </div>

                <div class="col-lg-6">
                    <span class="text-uppercase fw-bold" style="color: var(--royal-blue); font-size: 0.74rem; letter-spacing: 0.05em;">
                        Our Founding Story
                    </span>
                    <h2 class="fw-bold mb-2 mt-1" style="font-size: 1.25rem; font-weight: 800;">Modernizing Local Hardware Retail Since 2024</h2>
                    <p class="small text-secondary mb-0" style="line-height: 1.7;">
                        Founded in 2024 in {{ $supplier->city }}, {{ $stateName }}, {{ $supplier->company_name }} started with a straightforward goal: make buying hardware supplies as dependable and transparent as possible. By adopting Malaysia's SME 4.0 and LHDN MyInvois standards, we help our customers keep clean digital records while cutting down paper waste.
                    </p>
                </div>
            </div>

            <div>
                <span class="text-uppercase fw-bold" style="color: var(--royal-blue); font-size: 0.74rem; letter-spacing: 0.05em;">
                    Core Products, Services &amp; Expertise
                </span>
                <h3 class="fw-bold mb-3 mt-1" style="font-size: 1.15rem; font-weight: 800;">What We Offer</h3>

                <div class="row g-3">
                    <div class="col-sm-6 col-lg-3">
                        <div class="expertise-item">
                            <span class="expertise-icon" style="background: #EFF6FF; color: #1D4ED8;"><i class="bi bi-bricks"></i></span>
                            <h4 class="fw-bold mb-1" style="font-size: 0.92rem;">Building Materials</h4>
                            <p class="small text-secondary mb-0">
                                Portland cement, clay bricks, and high-tensile steel bars available by individual unit or discounted full pallets.
                            </p>
                        </div>
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <div class="expertise-item">
                            <span class="expertise-icon" style="background: #E0F2FE; color: #0284C7;"><i class="bi bi-wrench-adjustable-circle-fill"></i></span>
                            <h4 class="fw-bold mb-1" style="font-size: 0.92rem;">Plumbing, Electrical &amp; Paint</h4>
                            <p class="small text-secondary mb-0">
                                SIRIM-certified PVC pipes, wiring, MCB breakers, weather-resistant paints, and everyday contractor tools.
                            </p>
                        </div>
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <div class="expertise-item">
                            <span class="expertise-icon" style="background: #ECFDF5; color: #059669;"><i class="bi bi-file-earmark-check-fill"></i></span>
                            <h4 class="fw-bold mb-1" style="font-size: 0.92rem;">Digital LHDN E-Invoicing</h4>
                            <p class="small text-secondary mb-0">
                                Audit-ready PDF e-invoices dispatched straight to Telegram with QR verification and self-service walk-in claims.
                            </p>
                        </div>
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <div class="expertise-item">
                            <span class="expertise-icon" style="background: #EEF2FF; color: #4F46E5;"><i class="bi bi-truck"></i></span>
                            <h4 class="fw-bold mb-1" style="font-size: 0.92rem;">Trade Rewards &amp; Delivery</h4>
                            <p class="small text-secondary mb-0">
                                Earn 1 loyalty point per RM 10 ({{ $pointsPerBlock }} pts = RM {{ number_format($rmPerBlock, 2) }} rebate) plus site delivery with Lorry DO.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. PROOF OF TRUST: LIVE TELEMETRY, CREDENTIALS & TESTIMONIALS -->
        <section class="surface-card p-4 p-md-5 mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                <div>
                    <span class="text-uppercase fw-bold text-success" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                        Proof of Trust &amp; Green ESG Track Record
                    </span>
                    <h2 class="fw-bold mb-0 mt-1" style="font-size: 1.3rem; font-weight: 800;">Trusted by Local Contractors &amp; Homeowners</h2>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #EFF6FF; color: #1D4ED8;">
                        <i class="bi bi-patch-check-fill me-1"></i>SSM Registered
                    </span>
                    <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #ECFDF5; color: #059669;">
                        <i class="bi bi-shield-check me-1"></i>LHDN MyInvois Ready
                    </span>
                    <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #E0F2FE; color: #0369A1;">
                        <i class="bi bi-award-fill me-1"></i>SIRIM Product Lines
                    </span>
                </div>
            </div>

            <!-- Live Database Metrics -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="trust-stat-tile">
                        <div class="small text-secondary fw-semibold mb-1">Registered Trade Accounts</div>
                        <div class="fw-bold fs-3" style="color: var(--royal-navy);">{{ number_format($trustStats['registered_customers']) }}+</div>
                        <div class="text-secondary" style="font-size: 0.74rem;">Active contractor &amp; business buyers</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="trust-stat-tile">
                        <div class="small text-secondary fw-semibold mb-1">Completed Orders</div>
                        <div class="fw-bold fs-3" style="color: var(--royal-blue);">{{ number_format($trustStats['completed_orders']) }}+</div>
                        <div class="text-secondary" style="font-size: 0.74rem;">Verified counter &amp; site deliveries</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="trust-stat-tile">
                        <div class="small text-secondary fw-semibold mb-1">Active Hardware SKUs</div>
                        <div class="fw-bold fs-3" style="color: var(--royal-navy);">{{ number_format($trustStats['active_products']) }}</div>
                        <div class="text-secondary" style="font-size: 0.74rem;">Ready-stock building &amp; trade items</div>
                    </div>
                </div>
            </div>

            <!-- How We Save Paper (Green ESG) -->
            <div class="rounded-4 p-3 p-md-4 mb-4" style="background-color: #F0FDF4; border: 1px solid #BBF7D0;">
                <div class="fw-bold small text-success mb-1">
                    <i class="bi bi-tree-fill me-1"></i>How Our Store Goes Paperless (Green ESG)
                </div>
                <p class="small text-secondary mb-3">
                    As part of our commitment to reducing paper waste in hardware retail, here is how we replace traditional printed receipts:
                </p>
                <div class="row g-2 small">
                    <div class="col-md-4">
                        <div class="rounded-3 bg-white px-3 py-2 border border-success-subtle h-100">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-telegram text-success me-1"></i>Digital Telegram Receipts</div>
                            <div class="text-secondary" style="font-size: 0.76rem;">Official PDF e-invoices are sent straight to your phone instead of printing paper bills at the counter.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="rounded-3 bg-white px-3 py-2 border border-success-subtle h-100">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-cloud-check-fill text-success me-1"></i>Paperless Shop Records</div>
                            <div class="text-secondary" style="font-size: 0.76rem;">All LHDN e-invoices, sales history, and warranty records are archived digitally with no duplicate paper copies.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="rounded-3 bg-white px-3 py-2 border border-success-subtle h-100">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-qr-code text-success me-1"></i>Online E-Invoice Claims</div>
                            <div class="text-secondary" style="font-size: 0.76rem;">Walk-in customers can verify or request official e-invoices online without reprinting paper forms.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Testimonials -->
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="testimonial-card">
                        <div class="text-warning small mb-2">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <p class="small text-secondary mb-2" style="line-height: 1.6;">
                            "Our site supervisors no longer lose paper hardware receipts. Every pallet cement order comes with a PDF LHDN e-invoice straight to our Telegram for immediate accounting."
                        </p>
                        <div class="fw-bold small">Encik Razak, Registered Trade Contractor</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="testimonial-card">
                        <div class="text-warning small mb-2">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <p class="small text-secondary mb-2" style="line-height: 1.6;">
                            "Checking bulk bundle savings and our loyalty points before heading to the shop saves time, and the staff always process our orders quickly."
                        </p>
                        <div class="fw-bold small">Ah Seng Renovations, Regular Hardware Buyer</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. CALL TO ACTION (CTA) -->
        <section class="cta-banner mb-5">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <h2 class="fw-bold mb-2 text-white" style="font-size: 1.45rem; font-weight: 800;">
                        Ready to Order Hardware Supplies or Request Bulk Pricing?
                    </h2>
                    <p class="text-white text-opacity-90 small mb-0">
                        Browse our live product catalog or contact our store team directly for contractor quotes and delivery arrangements.
                    </p>
                </div>
                <div class="col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
                    <a href="{{ route('portal.home') }}#sec-catalog" class="btn btn-light rounded-pill px-4 py-2 fw-bold text-primary">
                        Browse Catalog <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    @if (! empty($supplier->email))
                        <a href="mailto:{{ $supplier->email }}?subject={{ rawurlencode('Hardware Inquiry: '.$supplier->company_name) }}" class="btn btn-outline-light rounded-pill px-4 py-2 fw-semibold">
                            <i class="bi bi-envelope-fill me-1"></i> Contact Us
                        </a>
                    @endif
                </div>
            </div>
        </section>

    </main>

    <!-- FULL-WIDTH FOOTER -->
    @include('portal.partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
