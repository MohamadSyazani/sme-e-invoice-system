@extends('layouts.admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-0">My Profile &amp; Security</h4>
        <small class="text-muted">Manage your display name and terminal login password</small>
    </div>
    <a href="{{ Auth::user()->role === 'OWNER' ? route('dashboard') : route('pos') }}" class="btn btn-light border text-secondary fw-semibold">
        <i class="bi bi-arrow-left me-1"></i> Back to Workspace
    </a>
</div>

@if($user->must_change_password || session('warning'))
    <div class="alert alert-warning border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-4">
        <i class="bi bi-shield-exclamation me-1"></i>
        {{ session('warning') ?? 'Password Update Required: Please set a new personal password before accessing other pages.' }}
    </div>
@endif

@if(session('success'))
    <div class="alert alert-success border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-4">
        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger border-0 rounded-4 shadow-sm fw-semibold py-2 px-3 small mb-4">
        <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card p-4 h-100">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-primary"
                     style="width: 52px; height: 52px; background-color: #E0F2FE; font-size: 1.2rem;">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <div class="fw-bold">{{ $user->name }}</div>
                    <small class="text-muted">{{ '@' . $user->username }} • {{ $user->role }}</small>
                </div>
            </div>

            <h6 class="fw-bold mb-3">Profile Information</h6>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Display Name</label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-2 mb-4">
                    <div class="col-6">
                        <label class="form-label small fw-semibold text-muted">Username</label>
                        <input type="text" class="form-control bg-light" value="{{ $user->username }}" readonly disabled>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold text-muted">Role &amp; Status</label>
                        <input type="text" class="form-control bg-light" value="{{ $user->role }} ({{ $user->status }})" readonly disabled>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary fw-semibold">
                    <i class="bi bi-check-lg me-1"></i> Save Profile
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card p-4 h-100">
            <h6 class="fw-bold mb-1">Update Password</h6>
            <small class="text-muted d-block mb-4">Use at least 8 characters including both letters and numbers.</small>

            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Current Password</label>
                    <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                    @error('current_password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">New Password</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="8" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary fw-semibold">
                    <i class="bi bi-key-fill me-1"></i> Update Password
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
