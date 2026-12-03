@extends('layouts.app')

@section('title', 'Lupa Password - Funfull')

@section('content')
<section class="auth-page">
    <div class="auth-container">
        <div class="auth-visual">
            <div class="auth-visual-content">
                <span class="auth-visual-badge">Reset Password</span>
                <h1>Lupa password? Tenang saja.</h1>
                <p>Masukkan email akunmu, kami kirimkan tautan untuk membuat password baru.</p>
                <div class="auth-food-image">
                    <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=900" alt="Makanan lezat Funfull" onerror="this.remove()">
                </div>
            </div>
        </div>

        <div class="auth-form-wrapper">
            <div class="auth-form-content">
                <a href="{{ route('login') }}" class="auth-back-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12H4m6-6l-6 6 6 6"/></svg>
                    Kembali ke Login
                </a>

                <div class="auth-heading">
                    <span class="auth-eyebrow">LUPA PASSWORD</span>
                    <h2>Kirim Tautan Reset</h2>
                    <p>Tautan berlaku 60 menit.</p>
                </div>

                <form class="auth-form" method="POST" action="{{ route('password.email') }}">
                    @csrf
                    @if (session('status'))
                        <div class="auth-message success" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="auth-message error" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <div class="form-group">
                        <label for="email">Alamat Email</label>
                        <div class="auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="contoh@email.com" autocomplete="email" required>
                        </div>
                    </div>

                    <button type="submit" class="auth-submit-button">
                        <span class="auth-submit-text">Kirim Tautan Reset</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6l6 6-6 6"/></svg>
                    </button>
                </form>

                <p class="auth-footer-note">Mode development (MAIL_MAILER=log): tautan reset tercatat di storage/logs/laravel.log.</p>
            </div>
        </div>
    </div>
</section>
@endsection
