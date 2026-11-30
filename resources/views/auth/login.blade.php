<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk - {{ $platformName ?? 'KasirLoka' }}</title>

    <!-- PWA -->
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#14532d">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">

    <!-- Bootstrap 5 CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- FontAwesome Icons -->
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        rel="stylesheet"
    >

    <!-- Custom Style -->
    <link
        href="{{ asset('assets/css/custom.css') }}?v={{ filemtime(public_path('assets/css/custom.css')) }}"
        rel="stylesheet"
    >

    <style>
        .login-brand-icon {
            width: 64px;
            height: 64px;
            background: rgba(163, 230, 53, 0.15);
            color: var(--light-accent);
            border-radius: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1rem;
            border: 1px solid rgba(163, 230, 53, 0.3);
        }
        .form-control:focus {
            border-color: var(--accent-green);
            box-shadow: 0 0 0 0.25rem rgba(46, 125, 50, 0.15);
        }
        .input-group-text {
            background-color: #f8fafc;
            border-color: #e2e8f0;
        }
    </style>
</head>
<body class="login-bg">

    <div class="login-card">
        <!-- Brand Header -->
        <div class="text-center mb-4">
            <a href="{{ route('landing') }}" class="text-decoration-none d-inline-block mb-3">
                <div class="login-brand-icon mb-0" style="background: linear-gradient(135deg, #11361b 0%, #166534 100%); color: #a3e635; border-color: rgba(163, 230, 53, 0.4);">
                    <i class="fa-solid fa-cash-register"></i>
                </div>
            </a>
            <h3 class="fw-bold text-dark mb-1">{{ $platformName ?? 'KasirLoka' }}</h3>
            <span class="badge bg-success bg-opacity-10 text-success fw-medium px-3 py-1 rounded-pill mb-2">
                Platform Kasir POS & Keuangan UMKM
            </span>
            <p class="text-muted small mb-0">Masuk ke dashboard toko atau terminal kasir Anda</p>
        </div>

        <!-- Flash Alerts -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 border-start border-4 border-success shadow-sm py-2 px-3 mb-3 small" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-circle-check text-success me-2 fs-6"></i>
                    <div>{{ session('success') }}</div>
                </div>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 border-start border-4 border-danger shadow-sm py-2 px-3 mb-3 small" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-triangle-exclamation text-danger me-2 fs-6"></i>
                    <div>{{ session('error') }}</div>
                </div>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 border-start border-4 border-danger shadow-sm py-2 px-3 mb-3 small" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-circle-xmark text-danger me-2 fs-6"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        <!-- Login Form -->
        <form action="{{ route('login') }}" method="POST">
            @csrf

            <!-- Username / Email -->
            <div class="mb-3">
                <label for="username" class="form-label fw-semibold text-dark small mb-1">
                    Username atau Email
                </label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fa-solid fa-user text-muted"></i>
                    </span>
                    <input
                        type="text"
                        name="username"
                        id="username"
                        class="form-control @error('username') is-invalid @enderror"
                        placeholder="Masukkan username atau email"
                        value="{{ old('username') }}"
                        required
                        autofocus
                        autocomplete="username"
                    >
                </div>
            </div>

            <!-- Password -->
            <div class="mb-3">
                <label for="password" class="form-label fw-semibold text-dark small mb-1">
                    Kata Sandi
                </label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fa-solid fa-lock text-muted"></i>
                    </span>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="••••••••"
                        required
                        autocomplete="current-password"
                    >
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        id="togglePassword"
                        tabindex="-1"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                    >
                        <i class="fa-solid fa-eye" id="togglePasswordIcon"></i>
                    </button>
                </div>
                @error('password')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <!-- Remember Me & Support Help -->
            @php
                $supportWaClean = preg_replace('/[^0-9]/', '', (string) ($supportWhatsapp ?? ''));
                if (str_starts_with($supportWaClean, '0')) {
                    $supportWaClean = '62' . substr($supportWaClean, 1);
                }
                $forgotWaMsg = 'Halo Admin ' . ($platformName ?? 'KasirLoka') . ', saya lupa kata sandi akun saya dan butuh bantuan reset password.';
            @endphp
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                <div class="form-check">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="remember"
                        id="remember"
                        {{ old('remember') ? 'checked' : '' }}
                    >
                    <label class="form-check-label text-muted small user-select-none" for="remember">
                        Ingat saya di perangkat ini
                    </label>
                </div>
                @if($supportWaClean !== '')
                    <a href="https://wa.me/{{ $supportWaClean }}?text={{ urlencode($forgotWaMsg) }}" target="_blank" rel="noopener noreferrer" class="small text-success text-decoration-none fw-semibold">
                        <i class="fa-brands fa-whatsapp me-1"></i>Lupa Sandi?
                    </a>
                @endif
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary-green w-100 py-2 fs-6 shadow-sm">
                <i class="fa-solid fa-right-to-bracket me-2"></i> Masuk
            </button>
        </form>

        <!-- Register CTA & Card Footer -->
        <div class="text-center mt-4 pt-3 border-top">
            <p class="small text-muted mb-2">
                Belum punya akun usaha?
                <a href="{{ route('register') }}" class="fw-bold text-success text-decoration-none">Daftar Gratis {{ $trialDays ?? 14 }} Hari</a>
            </p>
            <small class="text-muted d-block">
                <a href="{{ route('landing') }}" class="text-muted text-decoration-none me-2"><i class="fa-solid fa-arrow-left me-1"></i>Beranda</a>
                &middot; &copy; {{ date('Y') }} {{ $platformName ?? 'KasirLoka' }}
            </small>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- UI Transitions & Progress Bar Engine -->
    <script src="{{ asset('assets/js/ui-transitions.js') }}?v={{ filemtime(public_path('assets/js/ui-transitions.js')) }}"></script>

    <!-- Password Visibility Toggle & Service Worker -->
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const togglePasswordIcon = document.getElementById('togglePasswordIcon');

        togglePassword?.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            togglePasswordIcon.classList.toggle('fa-eye', !isPassword);
            togglePasswordIcon.classList.toggle('fa-eye-slash', isPassword);
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register("{{ asset('service-worker.js') }}").catch(function () {});
            });
        }
    </script>
    @include('layouts.partials.visitor-tracker')
</body>
</html>