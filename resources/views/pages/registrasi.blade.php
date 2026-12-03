@extends('layouts.app')

@section('title', 'Registrasi - Funfull')

@section('content')
<section class="auth-page">
    <div class="auth-container">

        {{-- ================= VISUAL ================= --}}
        <div class="auth-visual">
            <div class="auth-visual-content">
                <span class="auth-visual-badge">Join Funfull</span>

                <h1>Mulai Perjalanan Kuliner Serumu!</h1>

                <p>
                    Buat akun Funfull dan temukan berbagai pilihan makanan
                    favorit yang siap membuat harimu lebih menyenangkan.
                </p>

                <div class="auth-food-image">
                    <img
                        src="https://images.unsplash.com/photo-1547592180-85f173990554?w=900"
                        alt="Hidangan makanan Funfull"
                        onerror="this.remove()"
                    >
                </div>

                <div class="auth-visual-note">
                    <span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 11a7.5 5.5 0 0115 0z"/><path d="M3.5 14.5c1.5 1 2.5 1 4 0s2.5-1 4 0 2.5 1 4 0 2.5-1 4 0"/><path d="M4.5 17.5h15a2.5 2.5 0 01-2.5 2.5H7a2.5 2.5 0 01-2.5-2.5z"/></svg>
                    </span>
                    <div>
                        <strong>Satu akun, banyak pilihan!</strong>
                        <small>Pesan makanan favoritmu dengan lebih mudah.</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= FORM ================= --}}
        <div class="auth-form-wrapper">
            <div class="auth-form-content">

                <a href="/" class="auth-back-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12H4m6-6l-6 6 6 6"/></svg>
                    Kembali ke Beranda
                </a>

                <div class="auth-heading">
                    <span class="auth-eyebrow">REGISTRASI</span>
                    <h2>Buat Akun Baru</h2>
                    <p>Lengkapi data berikut untuk bergabung dengan Funfull.</p>
                </div>

                <form class="auth-form register-form" id="registerForm"
                    method="POST" action="{{ route('registrasi.store') }}">
                    @csrf
                    @if ($errors->any())
                        <div class="auth-message error" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <div class="form-group">
                        <label for="name">Nama Lengkap</label>
                        <div class="auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                            <input
                                type="text"
                                id="name"
                                name="name" value="{{ old('name') }}"
                                placeholder="Masukkan nama lengkap"
                                autocomplete="name"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="registerEmail">Alamat Email</label>
                        <div class="auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                            <input
                                type="email"
                                id="registerEmail"
                                name="email" value="{{ old('email') }}"
                                placeholder="contoh@email.com"
                                autocomplete="email"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="phone">Nomor Telepon</label>
                        <div class="auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg>
                            <input
                                type="tel"
                                id="phone"
                                name="phone" value="{{ old('phone') }}"
                                placeholder="Contoh: 081234567890"
                                pattern="[0-9]{10,15}"
                                title="Masukkan nomor telepon 10 sampai 15 digit"
                                autocomplete="tel"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="registerPassword">Password</label>

                        <div class="password-input-wrapper auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            <input
                                type="password"
                                id="registerPassword"
                                name="password"
                                placeholder="Minimal 8 karakter"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                onclick="toggleRegisterPassword('registerPassword', 'registerEye')"
                                aria-label="Tampilkan password"
                            >
                                <svg id="registerEye" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirmPassword">Konfirmasi Password</label>

                        <div class="password-input-wrapper auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            <input
                                type="password"
                                id="confirmPassword"
                                name="password_confirmation"
                                placeholder="Masukkan ulang password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                onclick="toggleRegisterPassword('confirmPassword', 'confirmEye')"
                                aria-label="Tampilkan konfirmasi password"
                            >
                                <svg id="confirmEye" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="register-terms">
                        <label>
                            <input type="checkbox" id="agreeTerms" name="terms" value="1" required>
                            <span>
                                Saya menyetujui <a href="/syarat-ketentuan" target="_blank">syarat dan ketentuan</a>
                                serta <a href="/kebijakan-privasi" target="_blank">kebijakan privasi</a> Funfull.
                            </span>
                        </label>
                    </div>

                    <button type="submit" class="auth-submit-button" id="registerBtn">
                        <span class="auth-submit-text">Daftar Sekarang</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6l6 6-6 6"/></svg>
                    </button>
                </form>

                <div class="auth-divider">
                    <span>atau</span>
                </div>

                <p class="auth-register-text">
                    Sudah punya akun?
                    <a href="/login">Masuk sekarang</a>
                </p>

                <p class="auth-register-text" style="margin-top:6px">
                    Ingin berjualan?
                    <a href="{{ route('seller.register') }}">Daftar sebagai Seller</a>
                </p>

                <p class="auth-footer-note">
                    Bergabunglah dan nikmati pengalaman memesan makanan
                    melalui Funfull.
                </p>

            </div>
        </div>

    </div>
</section>
@endsection

@push('scripts')
<script>
    function toggleRegisterPassword(inputId, eyeId) {
        const passwordInput = document.getElementById(inputId);
        const eyeIcon = document.getElementById(eyeId);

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