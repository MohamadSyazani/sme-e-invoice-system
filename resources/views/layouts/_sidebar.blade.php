{{-- Sidebar menu. Rendered twice: fixed on desktop, inside an offcanvas on phones. --}}
@php
    $user = auth()->user();
    $icon = 'width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
@endphp

<a class="brand" href="{{ route('dashboard') }}">
    <span class="brand-mark">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h7M9 16h5"/></svg>
    </span>
    SME E-Invoice
</a>

<nav class="side-nav" aria-label="Main menu">
    <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
        <svg {!! $icon !!}><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
        Dashboard
    </a>

    {{-- Module 1: Owner only --}}
    @if ($user->isOwner())
        <a class="side-link {{ request()->routeIs('staff.*') ? 'active' : '' }}" href="{{ route('staff.index') }}">
            <svg {!! $icon !!}><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
            Staff
        </a>
        <a class="side-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.login-logs') }}">
            <svg {!! $icon !!}><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/></svg>
            Login Report
        </a>
    @endif

    {{-- Module 2: every role (Cashier gets the read-only catalog) --}}
    <a class="side-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}">
        <svg {!! $icon !!}><path d="M21 8l-9-5-9 5 9 5z"/><path d="M3 8v8l9 5 9-5V8"/></svg>
        Products
    </a>

    {{-- Other modules: add your nav links here (Customers, POS, Ledger...). Use class="side-link". --}}
    @stack('nav-links')
</nav>

<div class="side-user">
    <a href="{{ route('profile.edit') }}" class="d-flex align-items-center gap-2" title="My profile">
        <span class="avatar">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        <span class="lh-sm" style="min-width: 0;">
            <span class="d-block fw-semibold small text-truncate">{{ $user->name }}</span>
            <span class="role">{{ $user->role }}</span>
        </span>
    </a>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-light w-100">Logout</button>
    </form>
</div>
