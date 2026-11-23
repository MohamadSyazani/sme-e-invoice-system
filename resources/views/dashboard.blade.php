@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h3 fw-bold mb-1">Welcome, {{ auth()->user()->name }}</h1>
    <p class="text-secondary mb-4">You are signed in as <strong>{{ auth()->user()->role }}</strong>.</p>

    @if ($stats)
        {{-- OWNER view --}}
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary small fw-medium">Active staff</span>
                            <span class="stat-icon tone-green"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg></span>
                        </div>
                        <div class="stat-value">{{ $stats['activeStaff'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary small fw-medium">Inactive staff</span>
                            <span class="stat-icon tone-amber"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg></span>
                        </div>
                        <div class="stat-value">{{ $stats['inactiveStaff'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary small fw-medium">Logins today</span>
                            <span class="stat-icon tone-blue"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5M15 12H3"/></svg></span>
                        </div>
                        <div class="stat-value">{{ $stats['loginsToday'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('reports.failed-logins') }}" class="text-decoration-none text-reset">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-secondary small fw-medium">Failed logins today</span>
                                <span class="stat-icon {{ $stats['failedToday'] > 0 ? 'tone-red' : 'tone-green' }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg></span>
                            </div>
                            <div class="stat-value {{ $stats['failedToday'] > 0 ? 'text-danger' : '' }}">{{ $stats['failedToday'] }}</div>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Logins this week <span class="text-secondary fw-normal small">(Monday to Sunday)</span></span>
                <a href="{{ route('reports.login-logs') }}" class="btn btn-sm btn-outline-secondary">Full report</a>
            </div>
            <div class="card-body p-4">
                <div class="week-chart" role="img"
                     aria-label="Successful logins this week: {{ collect($stats['week']['days'])->map(fn ($d) => $d['label'].' '.$d['count'])->implode(', ') }}">
                    @foreach ($stats['week']['days'] as $day)
                        <div class="week-col" data-day="{{ $day['label'] }}" data-count="{{ $day['count'] }}">
                            <span class="week-count">{{ $day['count'] }}</span>
                            <div class="week-bar {{ $day['isToday'] ? 'today' : '' }} {{ $day['count'] === 0 ? 'empty' : '' }}"
                                 style="height: {{ $day['count'] === 0 ? 4 : max(6, round($day['count'] / $stats['week']['max'] * 78)) }}%;"></div>
                            <span class="week-label {{ $day['isToday'] ? 'today' : '' }}">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        {{-- CASHIER view: latest login + low-stock heads-up. No financial or staff data is ever sent here. --}}
        <div class="row g-3">
            <div class="col-md-5 col-xl-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary small fw-medium">Your latest login</span>
                            <span class="stat-icon tone-blue"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5M15 12H3"/></svg></span>
                        </div>
                        @if ($cashier['lastLogin'])
                            <div class="stat-value">{{ $cashier['lastLogin']->login_at->format('h:i A') }}</div>
                            <div class="text-secondary small mt-2">{{ $cashier['lastLogin']->login_at->format('d M Y') }}</div>
                        @else
                            <div class="text-secondary">No login recorded yet.</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-7 col-xl-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Low stock</span>
                        <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="small fw-semibold">View products</a>
                    </div>
                    <div class="card-body py-2">
                        @forelse ($cashier['lowStock'] as $product)
                            <div class="d-flex justify-content-between align-items-center gap-3 py-2 {{ $loop->first ? '' : 'border-top' }}">
                                <span class="fw-semibold">{{ $product->name }}</span>
                                @if ($product->stock_quantity === 0)
                                    <span class="badge tone-red">OUT OF STOCK</span>
                                @else
                                    <span class="badge tone-amber">Only {{ number_format($product->stock_quantity) }} left</span>
                                @endif
                            </div>
                        @empty
                            <div class="text-secondary py-3">All products are well stocked.</div>
                        @endforelse
                        @if ($cashier['lowStockCount'] > $cashier['lowStock']->count())
                            <div class="text-secondary small pt-2 border-top">
                                and {{ $cashier['lowStockCount'] - $cashier['lowStock']->count() }} more
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
