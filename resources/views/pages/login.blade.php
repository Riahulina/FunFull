
@extends('layouts.app')

@section('title', 'Login - Funfull')

@section('content')
<section class="auth-page">
    <div class="auth-container">

        {{-- ================= VISUAL ================= --}}
        <div class="auth-visual">
            <div class="auth-visual-content">
                <span class="auth-visual-badge">Welcome to Funfull</span>

                <h1>Selamat Datang Kembali!</h1>

                <p>
                    Masuk ke akunmu dan nikmati berbagai pilihan makanan
                    favorit yang siap menemani harimu.
                </p>

                <div class="auth-food-image">
                    <img
                        src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=900"
                        alt="Makanan lezat Funfull"
                        onerror="this.remove()"
                    >
                </div>

                <div class="auth-visual-note">
                    <span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 21L4 6.5C7.5 4.5 16.5 4.5 20 6.5L12 21z"/>
                            <circle cx="10" cy="9" r="1"/>
                            <circle cx="14" cy="10.5" r="1"/>
                            <circle cx="12" cy="14.5" r=".8"/>
                        </svg>
                    </span>

                    <div>
                        <strong>Good food, good mood!</strong>
                        <small>Temukan makanan favoritmu di Funfull.</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= FORM ================= --}}
        <div class="auth-form-wrapper">
            <div class="auth-form-content">

                <a href="/" class="auth-back-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 12H4m6-6l-6 6 6 6"/>
                    </svg>
                    Kembali ke Beranda
                </a>

                <div class="auth-heading">
                    <span class="auth-eyebrow">LOGIN</span>
                    <h2>Masuk ke Akun</h2>
                    <p>Masukkan email dan password untuk melanjutkan.</p>
                </div>

                <form class="auth-form" id="loginForm" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    @if (session('status'))
                        <div class="auth-message success" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="auth-message error" role="alert">{{ $errors->first() }}</div>
                    @endif

                    {{-- EMAIL --}}
                    <div class="form-group">
                        <label for="email">Alamat Email</label>

                        <div class="auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                            </svg>

                            <input
                                type="email"
                                id="email"
                                name="email" value="{{ old('email') }}"
                                placeholder="contoh@email.com"
                                autocomplete="username"
                                required
                            >
                        </div>
                    </div>

                    {{-- PASSWORD --}}
                    <div class="form-group">
                        <label for="password">Password</label>

                        <div class="password-input-wrapper auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                            </svg>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                onclick="togglePassword()"
                                aria-label="Tampilkan password"
                            >
                                <svg
                                    id="passwordEye"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- INGAT SAYA DAN LUPA PASSWORD --}}
                    <div class="auth-options">
                        <label class="remember-option">
                            <input type="checkbox" name="remember">
                            <span>Ingat saya</span>
                        </label>

                        <a href="{{ route('password.request') }}" class="auth-small-link">
                            Lupa password?
                        </a>
                    </div>

                    {{-- TOMBOL LOGIN --}}
                    <button type="submit" class="auth-submit-button" id="loginBtn">
                        <span class="auth-submit-text">Masuk Sekarang</span>

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 12h16m-6-6l6 6-6 6"/>
                        </svg>
                    </button>

                    

                </form>

                <div class="auth-divider">
                    <span>atau</span>
                </div>

                <p class="auth-register-text">
                    Belum punya akun?
                    <a href="/registrasi">Daftar sekarang</a>
                </p>

                <p class="auth-register-text" style="margin-top:6px">
                    Punya usaha kuliner?
                    <a href="{{ route('seller.register') }}">Daftar jadi Seller</a>
                </p>

                <p class="auth-footer-note">
                    Dengan masuk, kamu dapat menikmati pengalaman memesan
                    makanan melalui Funfull.
                </p>

            </div>
        </div>

    </div>
</section>
@endsection

@push('scripts')
<script>
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('passwordEye');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';

            eyeIcon.innerHTML = `
                <path d="M3 3l18 18"/>
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a16 16 0 0 1-3.1 3.8"/>
                <path d="M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.2 0 2.3-.2 3.3-.6"/>
            `;
        } else {
            passwordInput.type = 'password';

            eyeIcon.innerHTML = `
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
            `;
        }
    }
</script>
@endpush