<footer id="sec-store" class="w-100 bg-white border-top mt-4" style="border-color: var(--border-soft) !important;">
    <div class="container py-4 py-md-5">
        <div class="row g-4 small">
            <!-- Column 1: Company Identity -->
            <div class="col-md-4">
                <div class="fw-bold mb-1" style="color: var(--text-main); font-size: 0.96rem;">
                    {{ $supplier->company_name }}
                </div>
                @if (! empty($supplier->brn_ssm))
                    <div class="text-secondary mb-1">
                        Reg. No.: {{ $supplier->brn_ssm }}
                    </div>
                @endif
                @if (! empty($supplier->sst_reg_no))
                    <div class="text-secondary mb-2">
                        SST No.: {{ $supplier->sst_reg_no }}
                    </div>
                @endif
                <p class="text-secondary mb-0 mt-2" style="line-height: 1.6;">
                    {{ $supplier->business_activity ?: 'Retail sale of hardware, paints, plumbing and building materials.' }}
                </p>
            </div>

            <!-- Column 2: Store Location & Contact -->
            <div class="col-md-4">
                <div class="fw-bold mb-2">Store Location &amp; Contact</div>
                <div class="text-secondary">{{ $supplier->address }}</div>
                <div class="text-secondary">{{ $supplier->postcode }} {{ $supplier->city }}, {{ $stateName }}</div>
                @if (! empty($supplier->phone))
                    <div class="text-secondary mt-2">Tel: {{ $supplier->phone }}</div>
                @endif
                @if (! empty($supplier->email))
                    <div class="text-secondary mt-1">
                        Email:
                        <a href="mailto:{{ $supplier->email }}?subject={{ rawurlencode('Hardware Inquiry: '.$supplier->company_name) }}" class="text-decoration-none text-secondary">
                            {{ $supplier->email }}
                        </a>
                    </div>
                @endif
                <div class="text-secondary mt-1">Mon–Sat: 8:30 AM – 6:00 PM</div>
            </div>

            <!-- Column 3: Customer Quick Links (2 x 3 grid) -->
            <div class="col-md-4">
                <div class="fw-bold mb-2">Quick Links</div>
                <ul class="list-unstyled row row-cols-2 g-2 mb-0">
                    <li class="col">
                        <a href="{{ route('portal.home') }}" class="text-decoration-none text-secondary">Home</a>
                    </li>
                    <li class="col">
                        <a href="{{ route('portal.about') }}" class="text-decoration-none text-secondary">About Us</a>
                    </li>
                    <li class="col">
                        <a href="{{ route('portal.home') }}#sec-promos" class="text-decoration-none text-secondary">Promotions</a>
                    </li>
                    <li class="col">
                        <a href="{{ route('portal.home') }}#sec-catalog" class="text-decoration-none text-secondary">Product Catalog</a>
                    </li>
                    <li class="col">
                        <a href="{{ route('portal.home') }}#sec-member" class="text-decoration-none text-secondary">Loyalty Rewards</a>
                    </li>
                    @if (! empty($supplier->email))
                        <li class="col">
                            <a href="mailto:{{ $supplier->email }}?subject={{ rawurlencode('Hardware Inquiry: '.$supplier->company_name) }}" class="text-decoration-none text-secondary">Contact Us</a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>

        <!-- Bottom Copyright Bar -->
        <div class="pt-3 mt-4 border-top small text-secondary text-center text-md-start">
            <span>© {{ date('Y') }} {{ $supplier->company_name }}. All rights reserved.</span>
        </div>
    </div>
</footer>
