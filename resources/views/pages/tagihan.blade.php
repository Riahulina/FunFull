@extends('layouts.app')

@section('title', 'Tagihan '.$payment->code.' - Funfull')

@section('content')
@php
    // $payment (dengan orders) & $manual dari PaymentController@show
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $tone = ['menunggu' => 'info', 'lunas' => 'ok', 'cod' => 'ok'][$payment->status] ?? 'err';
@endphp
<section class="fx-page">
    <div class="container" style="max-width:860px">
        <a href="/riwayat-pesanan" class="fx-link">← Riwayat Pesanan</a>
        <h1 style="margin-top:12px">Tagihan Pembayaran</h1>

        @if (session('order_success'))
            <div class="fx-alert ok">Pesanan berhasil dibuat: <strong>#{{ implode(', #', session('order_success')) }}</strong>. Selesaikan pembayaran agar toko dapat memproses pesananmu.</div>
        @endif

        <div class="fx-two">
            <div class="fx-card" style="display:grid;gap:14px;align-content:start">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                    <div>
                        <p class="fx-muted">Kode pembayaran</p>
                        <h2 style="letter-spacing:.04em">{{ $payment->code }}</h2>
                    </div>
                    <span class="fx-chip {{ $tone === 'ok' ? 'green' : ($tone === 'err' ? 'red' : '') }}">{{ $payment->statusLabel() }}</span>
                </div>

                <div>
                    <p class="fx-muted">Total yang harus dibayar</p>
                    <p style="font-size:30px;font-weight:800;color:#D91E2A;margin:0">{{ $rp($payment->amount) }}</p>
                    <p class="fx-muted">Metode: <strong>{{ $payment->methodLabel() }}</strong></p>
                </div>

                @if ($payment->isPending())
                    @if ($payment->expires_at)
                        <div class="fx-flash-banner">
                            <span class="fx-muted">Bayar sebelum</span>
                            <span class="fx-countdown" data-countdown="{{ $payment->expires_at->toIso8601String() }}"><b>00</b><b>00</b><b>00</b></span>
                        </div>
                        <p class="fx-muted">Batas waktu: {{ $payment->expires_at->translatedFormat('d M Y, H.i') }} WIB. Lewat dari itu pesanan dibatalkan otomatis.</p>
                    @endif

                    @if ($payment->payment_url)
                        <a href="{{ $payment->payment_url }}" class="fx-btn green" target="_blank" rel="noopener" style="justify-self:start">Bayar Sekarang</a>
                    @elseif ($payment->payment_token)
                        <div class="fx-alert info">Kode / nomor pembayaran: <strong>{{ $payment->payment_token }}</strong></div>
                    @elseif ($manual)
                        <div class="fx-alert info">
                            Pembayaran online belum terhubung payment gateway. Untuk sementara, toko akan
                            mengonfirmasi pembayaranmu secara manual.
                        </div>
                    @endif

                    <div style="display:flex;gap:10px;flex-wrap:wrap">
                        <form method="POST" action="{{ route('payments.check', $payment) }}">@csrf<button type="submit" class="fx-btn ghost">Cek Status Pembayaran</button></form>
                        @php $cancelable = $payment->orders->first(fn ($o) => $o->canBeCancelledByCustomer()); @endphp
                        @if ($cancelable)
                            <form method="POST" action="{{ route('orders.cancel', $cancelable) }}" onsubmit="return confirm('Batalkan semua pesanan dalam tagihan ini?')">
                                @csrf
                                <input type="hidden" name="alasan" value="Dibatalkan pelanggan sebelum membayar.">
                                <button type="submit" class="fx-btn ghost">Batalkan Pesanan</button>
                            </form>
                        @endif
                    </div>
                @elseif ($payment->status === 'lunas')
                    <div class="fx-alert ok">Pembayaran diterima {{ $payment->paid_at?->translatedFormat('d M Y, H.i') }}. Pesananmu sudah diteruskan ke toko.</div>
                @elseif (in_array($payment->status, ['kedaluwarsa', 'gagal', 'dibatalkan']))
                    <div class="fx-alert err">Tagihan ini {{ strtolower($payment->statusLabel()) }} dan pesanannya dibatalkan. Silakan pesan ulang dari katalog.</div>
                    <a href="/katalog-menu" class="fx-btn" style="justify-self:start">Pesan Lagi</a>
                @endif
            </div>

            <div class="fx-card">
                <h2>Rincian Pesanan</h2>
                <p class="fx-muted" style="margin-bottom:10px">Satu tagihan untuk {{ $payment->orders->count() }} pesanan</p>
                <ul class="fx-list">
                    @foreach ($payment->orders as $o)
                        <li>
                            <span>
                                <a href="{{ route('orders.track', $o) }}" class="fx-link">#{{ $o->code }}</a> · {{ $o->store->name }}<br>
                                <small class="fx-muted">{{ $o->itemsSummary() }}</small><br>
                                <small class="fx-muted">{{ $o->statusLabel() }}</small>
                            </span>
                            <b>{{ $rp($o->total) }}</b>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection
