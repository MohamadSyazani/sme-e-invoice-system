@extends('layouts.app')

@section('title', 'Login')

@section('content')
    <div class="auth-split">
        <section class="auth-brand">
            <div class="d-flex align-items-center gap-2">
                <span class="brand-mark" style="width:42px;height:42px;border-radius:12px;background:var(--accent);color:var(--brand-dark);display:flex;align-items:center;justify-content:center;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h7M9 16h5"/></svg>
                </span>
                <span class="fw-bold fs-5">SME E-Invoice System</span>
            </div>

            <div style="max-width: 460px;">
                <h1 class="mb-3">Invoices, stock and customers in one place.</h1>
                <p class="mb-0" style="color:#CFE5DF; line-height:1.6;">
                    Hardware shop POS, inventory &amp; e-invoicing. Sell faster, keep a record of every action,
                    and stay ready for LHDN e-invoicing.
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <span class="auth-pill">Role-based access</span>
                <span class="auth-pill">Login audit trail</span>
                <span class="auth-pill">Brute-force lockout</span>
            </div>
        </section>

        <section class="auth-form">
            <div class="auth-card">
                <h2 class="h4 fw-bold mb-1">Sign in</h2>
                <p class="text-secondary small mb-4">Enter your username and password.</p>

                <form method="POST" action="{{ route('login.store') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold small">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}"
                               class="form-control @error('username') is-invalid @enderror"
                               required autofocus autocomplete="username">
                        @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold small">Password</label>
                        <div class="position-relative">
                            <input type="password" id="password" name="password"
                                   class="form-control pe-5 @error('password') is-invalid @enderror"
                                   required autocomplete="current-password">
                            <button type="button" id="toggle-password" aria-label="Show password"
                                    class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-secondary"
                                    style="width:44px;height:44px;padding:0;">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                        <label class="form-check-label" for="remember">Keep me signed in</label>
                    </div>

                    @if ($retryAfter > 0)
                        <div id="lockout-alert" class="alert alert-warning py-2 mb-3" role="alert"
                             data-seconds="{{ $retryAfter }}" data-username="{{ $lockedUsername }}">
                            Too many attempts, please wait
                            <strong id="lockout-timer">{{ gmdate('i:s', $retryAfter) }}</strong>
                        </div>
                    @endif

                    <button type="submit" id="login-button" class="btn btn-primary w-100 py-2"
                            @disabled($retryAfter > 0)>Login</button>
                </form>
            </div>
        </section>
    </div>
@endsection

@if ($retryAfter > 0)
    @push('scripts')
        <script>
            (function () {
                var alertBox = document.getElementById('lockout-alert');
                var timer = document.getElementById('lockout-timer');
                var button = document.getElementById('login-button');
                var usernameInput = document.getElementById('username');
                var lockedUsername = alertBox.dataset.username;
                var endsAt = Date.now() + parseInt(alertBox.dataset.seconds, 10) * 1000;
                var expired = false;
                var handle;

                function pad(n) { return String(n).padStart(2, '0'); }

                // The lock belongs to one username only: typing a different username frees the form.
                function render() {
                    var same = usernameInput.value.trim().toLowerCase() === lockedUsername;
                    alertBox.className = 'alert py-2 mb-3 ' + (expired ? 'alert-success' : 'alert-warning');
                    alertBox.hidden = !same;
                    button.disabled = same && !expired;
                }

                function tick() {
                    var left = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
                    timer.textContent = pad(Math.floor(left / 60)) + ':' + pad(left % 60);

                    if (left === 0) {
                        clearInterval(handle);
                        expired = true;
                        alertBox.textContent = 'You can try again now.';
                        render();
                    }
                }

                usernameInput.addEventListener('input', render);
                handle = setInterval(tick, 250);
                tick();
                render();
            })();
        </script>
    @endpush
@endif

@push('scripts')
    <script>
        (function () {
            var field = document.getElementById('password');
            var toggle = document.getElementById('toggle-password');
            toggle.addEventListener('click', function () {
                var show = field.type === 'password';
                field.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        })();
    </script>
@endpush
