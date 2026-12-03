@extends('layouts.app')

@section('title', 'Buat Password Baru - Funfull')

@section('content')
<section class="auth-page">
    <div class="auth-container">
        <div class="auth-visual">
            <div class="auth-visual-content">
                <span class="auth-visual-badge">Reset Password</span>
                <h1>Buat password baru</h1>
                <p>Gunakan minimal 8 karakter yang mudah kamu ingat namun sulit ditebak.</p>
                <div class="auth-food-image">
                    <img src="https://images.unsplash.com/photo-1547592180-85f173990554?w=900" alt="Hidangan Funfull" onerror="this.remove()">
                </div>
            </div>
        </div>

        <div class="auth-form-wrapper">
            <div class="auth-form-content">
                <div class="auth-heading">
                    <span class="auth-eyebrow">PASSWORD BARU</span>
                    <h2>Atur Ulang Password</h2>
                </div>

                <form class="auth-form" method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    @if ($errors->any())
                        <div class="auth-message error" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <div class="form-group">
                        <label for="email">Alamat Email</label>
                        <div class="auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25"/></svg>
                            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password Baru</label>
                        <div class="auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            <input type="password" id="password" name="password" minlength="8" required autocomplete="new-password" placeholder="Minimal 8 karakter">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Konfirmasi Password</label>
                        <div class="auth-input">
                            <svg class="auth-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required autocomplete="new-password" placeholder="Ulangi password">
                        </div>
                    </div>

                    <button type="submit" class="auth-submit-button">
                        <span class="auth-submit-text">Simpan Password</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6l6 6-6 6"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
