@php
    $isOwner = Auth::user() && Auth::user()->role === 'OWNER';
    $pendingClaims = (int) ($pendingBuyerClaimsCount ?? 0);

    $tabGroups = [
        'orders' => [
            [
                'label' => 'All Invoices',
                'icon' => 'bi-receipt',
                'route' => route('orders.index'),
                'active' => request()->routeIs('orders.index') || request()->routeIs('invoice.*'),
                'visible' => true,
                'badge' => 0,
            ],
            [
                'label' => 'Buyer Claims',
                'icon' => 'bi-inbox',
                'route' => route('customers.einvoice-requests.index'),
                'active' => request()->routeIs('customers.einvoice-requests.*'),
                'visible' => true,
                'badge' => $pendingClaims,
            ],
            [
                'label' => 'Monthly Consolidation',
                'icon' => 'bi-layers',
                'route' => route('consolidation.index'),
                'active' => request()->routeIs('consolidation.*'),
                'visible' => $isOwner,
                'badge' => 0,
            ],
            [
                'label' => 'Daily Report',
                'icon' => 'bi-journal-check',
                'route' => route('orders.report'),
                'active' => request()->routeIs('orders.report'),
                'visible' => true,
                'badge' => 0,
            ],
        ],
        'inventory' => [
            [
                'label' => 'Product Catalog',
                'icon' => 'bi-box-seam',
                'route' => route('products.index'),
                'active' => request()->routeIs('products.index') || request()->routeIs('products.create') || request()->routeIs('products.edit'),
                'visible' => $isOwner,
                'badge' => 0,
            ],
            [
                'label' => 'Valuation & Category Report',
                'icon' => 'bi-clipboard-data',
                'route' => route('products.report'),
                'active' => request()->routeIs('products.report'),
                'visible' => $isOwner,
                'badge' => 0,
            ],
        ],
        'customers' => [
            [
                'label' => 'Buyer Directory',
                'icon' => 'bi-people',
                'route' => route('customers.index'),
                'active' => request()->routeIs('customers.index'),
                'visible' => true,
                'badge' => 0,
            ],
            [
                'label' => 'Tax & Hutang Report',
                'icon' => 'bi-file-earmark-bar-graph',
                'route' => route('customers.report'),
                'active' => request()->routeIs('customers.report'),
                'visible' => $isOwner,
                'badge' => 0,
            ],
        ],
        'settings' => [
            [
                'label' => 'Supplier Tax Profile',
                'icon' => 'bi-building-gear',
                'route' => route('settings.supplier.edit'),
                'active' => request()->routeIs('settings.supplier.*'),
                'visible' => $isOwner,
                'badge' => 0,
            ],
            [
                'label' => 'Staff Accounts',
                'icon' => 'bi-person-badge',
                'route' => route('staff.index'),
                'active' => request()->routeIs('staff.index'),
                'visible' => $isOwner,
                'badge' => 0,
            ],
            [
                'label' => 'Security Login Audit',
                'icon' => 'bi-shield-check',
                'route' => route('staff.audit'),
                'active' => request()->routeIs('staff.audit'),
                'visible' => $isOwner,
                'badge' => 0,
            ],
        ],
    ];

    $tabs = array_values(array_filter(
        $tabGroups[$module] ?? [],
        static fn (array $tab): bool => $tab['visible']
    ));
@endphp

@if(count($tabs) > 0)
<div class="d-print-none mb-3">
    <ul class="nav nav-pills gap-2 flex-nowrap overflow-x-auto bg-white p-2 rounded-4 shadow-sm border" style="border-color: #EEF2F6 !important; -webkit-overflow-scrolling: touch;">
        @foreach($tabs as $tab)
            <li class="nav-item flex-shrink-0">
                <a href="{{ $tab['route'] }}"
                   class="nav-link d-inline-flex align-items-center gap-2 rounded-3 px-3 py-2 small fw-semibold text-nowrap {{ $tab['active'] ? 'active shadow-sm' : 'text-secondary' }}"
                   style="{{ $tab['active'] ? 'background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%); color: #FFFFFF;' : '' }}">
                    <i class="bi {{ $tab['icon'] }}"></i>
                    <span>{{ $tab['label'] }}</span>
                    @if($tab['badge'] > 0)
                        <span class="badge rounded-pill {{ $tab['active'] ? 'bg-white text-primary' : 'bg-warning text-dark' }}">
                            {{ $tab['badge'] }}
                        </span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
</div>
@endif
