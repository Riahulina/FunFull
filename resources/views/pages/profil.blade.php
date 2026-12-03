@extends('layouts.app')

@section('title', 'Profil Saya - Funfull')

@section('content')
<section class="fx-page">
    <div class="container">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px">
            <h1 style="margin:0">Halo, {{ $user->name }}!</h1>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="fx-btn ghost">Keluar</button></form>
        </div>

        <div class="fx-two">
            <div class="fx-stack">
                <div class="fx-card">
                    <h2>Profil Akun</h2>
                    <p class="fx-muted" style="margin-bottom:14px">{{ $user->roleLabel() }} · terdaftar {{ $user->created_at->translatedFormat('d M Y') }} · {{ $orderCount }} pesanan</p>
                    <form method="POST" action="{{ route('profile.update') }}" class="fx-form">
                        @csrf @method('PUT')
                        <div class="fx-field">
                            <label for="name">Nama lengkap</label>
                            <input id="name" name="name" class="fx-input" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="fx-grid2">
                            <div class="fx-field">
                                <label for="email">Email</label>
                                <input id="email" type="email" name="email" class="fx-input" value="{{ old('email', $user->email) }}" required>
                            </div>
                            <div class="fx-field">
                                <label for="phone">Nomor telepon</label>
                                <input id="phone" name="phone" class="fx-input" value="{{ old('phone', $user->phone) }}">
                            </div>
                        </div>
                        <button type="submit" class="fx-btn" style="justify-self:start">Simpan Profil</button>
                    </form>
                </div>

                <div class="fx-card">
                    <h2>Ubah Password</h2>
                    <form method="POST" action="{{ route('profile.password') }}" class="fx-form" style="margin-top:12px">
                        @csrf @method('PUT')
                        <div class="fx-field">
                            <label for="current_password">Password saat ini</label>
                            <input id="current_password" type="password" name="current_password" class="fx-input" required autocomplete="current-password">
                            @error('current_password')<span class="fx-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="fx-grid2">
                            <div class="fx-field">
                                <label for="password">Password baru</label>
                                <input id="password" type="password" name="password" class="fx-input" minlength="8" required autocomplete="new-password">
                            </div>
                            <div class="fx-field">
                                <label for="password_confirmation">Konfirmasi</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" class="fx-input" minlength="8" required autocomplete="new-password">
                            </div>
                        </div>
                        <button type="submit" class="fx-btn ghost" style="justify-self:start">Ubah Password</button>
                    </form>
                </div>
            </div>

            <div class="fx-stack">
                <div class="fx-card" id="ulasan-platform">
                    <h2>Ulasan untuk Funfull</h2>
                    <p class="fx-muted" style="margin-bottom:12px">Bagaimana pengalamanmu memakai Funfull? Ulasan tampil di beranda setelah disimpan.</p>
                    @if ($platformReview?->status === 'disembunyikan')
                        <div class="fx-alert err">Ulasanmu sedang disembunyikan oleh Admin.</div>
                    @endif
                    <form method="POST" action="{{ route('platform-review.store') }}" class="fx-form">
                        @csrf
                        @php $rating = (int) old('rating', $platformReview?->rating); @endphp
                        <div class="fx-star-input" role="radiogroup" aria-label="Rating Funfull">
                            @for ($i = 5; $i >= 1; $i--)
                                <input type="radio" id="pr-{{ $i }}" name="rating" value="{{ $i }}" @checked($rating === $i) required>
                                <label for="pr-{{ $i }}" title="{{ $i }} bintang">★</label>
                            @endfor
                        </div>
                        <input name="judul" class="fx-input" maxlength="120" placeholder="Judul singkat (opsional)" value="{{ old('judul', $platformReview?->title) }}">
                        <textarea name="komentar" class="fx-textarea" required minlength="5" maxlength="1000" placeholder="Tulis pengalamanmu...">{{ old('komentar', $platformReview?->comment) }}</textarea>
                        <button type="submit" class="fx-btn green" style="justify-self:start">{{ $platformReview ? 'Perbarui Ulasan' : 'Kirim Ulasan' }}</button>
                    </form>
                </div>

                <div class="fx-card">
                    <h2>Notifikasi Terbaru</h2>
                    @if ($notifications->isEmpty())
                        <p class="fx-muted">Belum ada notifikasi.</p>
                    @else
                        <ul class="fx-list" style="margin-top:10px">
                            @foreach ($notifications as $n)
                                <li>
                                    <span>
                                        @if ($n->url)<a href="{{ $n->url }}" class="fx-link">{{ $n->title }}</a>@else<strong>{{ $n->title }}</strong>@endif
                                        @if ($n->body)<br><small class="fx-muted">{{ $n->body }}</small>@endif
                                    </span>
                                    <small class="fx-muted">{{ $n->created_at->diffForHumans() }}</small>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="fx-card">
                    <h2>Aktivitas Akun</h2>
                    <ul class="fx-list" style="margin-top:10px">
                        @forelse ($activities as $a)
                            <li><span>{{ $a->action }}@if ($a->target) · {{ $a->target }}@endif</span><small class="fx-muted">{{ $a->created_at->translatedFormat('d M H.i') }}</small></li>
                        @empty
                            <li><span class="fx-muted">Belum ada aktivitas.</span></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
