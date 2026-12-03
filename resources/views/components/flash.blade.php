{{-- Notifikasi singkat dari server (session status & error validasi). Halaman login/registrasi punya pesan sendiri. --}}
@php
    $isAuthPage = request()->is('login', 'registrasi', 'lupa-password', 'reset-password/*', 'daftar-seller');
    $okMsg = session('status');
    $errMsgs = $isAuthPage ? [] : array_slice($errors->all(), 0, 3);
@endphp
@if (! $isAuthPage && ($okMsg || $errMsgs))
    <div class="fx-flash" id="fxFlash" role="status" aria-live="polite">
        @if ($okMsg)
            <div class="fx-flash-item ok"><span>{{ $okMsg }}</span><button type="button" aria-label="Tutup" onclick="this.parentElement.remove()">×</button></div>
        @endif
        @foreach ($errMsgs as $msg)
            <div class="fx-flash-item err"><span>{{ $msg }}</span><button type="button" aria-label="Tutup" onclick="this.parentElement.remove()">×</button></div>
        @endforeach
    </div>
    <script>setTimeout(function () { var f = document.getElementById('fxFlash'); if (f) f.remove(); }, 6000);</script>
@endif
