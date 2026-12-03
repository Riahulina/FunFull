@extends('layouts.dashboard')
@section('panel_role', 'seller')
@section('panel_name', 'Seller')

@section('panel_sidebar')
    @include('components.dashboard.seller-sidebar')
@endsection

@push('scripts')
{{-- Cek notifikasi tiap 30 detik: pesanan/ulasan/pengaduan baru → toast (+ bunyi bila preferensi "Suara notifikasi" aktif) --}}
<script>
(function () {
    var soundOn = @json((bool) auth()->user()?->store?->pref('sound', true));
    var last = null;

    function beep() {
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            [0, 0.18].forEach(function (t) {
                var o = ctx.createOscillator(), g = ctx.createGain();
                o.type = 'sine'; o.frequency.value = 880;
                g.gain.setValueAtTime(0.15, ctx.currentTime + t);
                g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + t + 0.15);
                o.connect(g); g.connect(ctx.destination);
                o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + 0.16);
            });
        } catch (e) {}
    }

    function poll() {
        if (!window.ff) return;
        window.ff.request('/notifikasi').then(function (res) {
            if (last !== null && res.unread > last) {
                var newest = res.items.filter(function (n) { return !n.read; })[0];
                window.funfullToast(newest ? newest.title : 'Ada notifikasi baru');
                if (soundOn) beep();
            }
            last = res.unread;
        }).catch(function () {});
    }

    poll();
    setInterval(poll, 30000);
})();
</script>
@endpush
