@extends('layouts.app')

@section('title', 'Lacak Pesanan #'.$order->code.' - Funfull')

@section('content')

@php
    $ikon = [
        'check' => '<polyline points="20 6 9 17 4 12"/>',
        'gear'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'truck' => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'x'     => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
    ];

    // urutan progres pesanan: state done | now | next
    $order_ = ['menunggu' => 0, 'diproses' => 1, 'siap' => 2, 'selesai' => 3];
    $pos = $order_[$order->status] ?? -1;
    $jam = fn ($t) => $t ? $t->format('H.i') : '-';
    $langkah = [
        ['label' => 'Pesanan Diterima', 'waktu' => $jam($order->created_at), 'ikon' => 'check'],
        ['label' => 'Diproses', 'waktu' => $jam($order->accepted_at), 'ikon' => 'gear'],
        ['label' => $order->order_type === 'delivery' ? 'Sedang Diantar' : 'Siap Diambil', 'waktu' => $jam($order->ready_at), 'ikon' => 'truck'],
        ['label' => 'Selesai', 'waktu' => $jam($order->completed_at), 'ikon' => 'check'],
    ];
    foreach ($langkah as $i => &$l) {
        $l['state'] = $pos === 3 ? 'done' : ($i < $pos ? 'done' : ($i === $pos ? 'now' : 'next'));
    }
    unset($l);
    if ($order->status === 'dibatalkan') {
        $langkah = [
            ['label' => 'Pesanan Diterima', 'waktu' => $jam($order->created_at), 'ikon' => 'check', 'state' => 'done'],
            ['label' => 'Dibatalkan', 'waktu' => $jam($order->cancelled_at), 'ikon' => 'x', 'state' => 'now'],
        ];
    }
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $first = $order->items->first();
@endphp

<section class="ff-page">
    <div class="container">

        <h1 class="ff-title">Lacak Pesanan</h1>

        {{-- PROGRES PESANAN --}}
        <div class="ff-track">
            <div class="ff-track-steps">
                @foreach ($langkah as $step)
                    <div class="ff-tstep is-{{ $step['state'] }}">
                        <span class="ff-tstep-ico">
                            <svg class="ff-ico" viewBox="0 0 24 24">{!! $ikon[$step['ikon']] !!}</svg>
                        </span>
                        <strong>{{ $step['label'] }}</strong>
                        <span>{{ $step['waktu'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- RINGKASAN PESANAN --}}
        <a href="/riwayat-pesanan" class="ff-card ff-track-order">

            <img src="{{ $first?->imageUrl() }}" alt="Pesanan {{ $order->code }}">

            <div>
                <p class="ff-track-code">#{{ $order->code }} · {{ $order->store->name }}</p>
                <p class="ff-track-items">{{ $order->itemsSummary() }}</p>
                <p class="ff-track-total">Total</p>
            </div>

            <div class="ff-track-side">
                <span class="ff-pill {{ $order->customerClass() }}">{{ $order->statusLabel() }}</span>
                <span class="ff-track-price">{{ $rp($order->total) }}</span>
            </div>

            <svg class="ff-ico" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
        </a>

        <div class="fx-two" style="margin-top:20px">

            {{-- DETAIL & ULASAN --}}
            <div class="fx-card">
                <h2>Detail Pesanan</h2>
                <p class="fx-muted">{{ $order->created_at->translatedFormat('d M Y, H.i') }} · {{ $order->typeLabel() }} · {{ $order->paymentLabel() }}</p>
                @if ($order->address)<p class="fx-muted">Alamat: {{ $order->address }}</p>@endif
                @if ($order->note)<p class="fx-muted">Catatan: {{ $order->note }}</p>@endif
                @if ($order->cancel_reason)<p class="fx-alert err" style="margin-top:10px">{{ $order->cancel_reason }}</p>@endif
                @if ($order->awaitingPayment() && $order->payment)
                    <div class="fx-alert info" style="margin-top:10px">
                        Pesanan menunggu pembayaran.
                        <a href="{{ route('payments.show', $order->payment) }}" class="fx-link">Bayar sekarang →</a>
                    </div>
                @endif

                <div class="fx-items" style="margin-top:14px">
                    @foreach ($order->items as $item)
                        <div class="fx-item">
                            <img src="{{ $item->imageUrl() }}" alt="{{ $item->product_name }}">
                            <div>
                                <strong>{{ $item->product_name }}</strong>
                                <div class="fx-muted">{{ $item->qty }} x {{ $rp($item->price) }}{{ $item->flash_sale_id ? ' · ⚡ flash sale' : '' }}</div>
                            </div>
                            <b>{{ $rp($item->subtotal) }}</b>

                            @if ($order->canBeReviewed())
                                <div class="fx-item-review">
                                    @if ($item->review)
                                        <span class="fx-stars">{{ str_repeat('★', $item->review->rating) }}{{ str_repeat('☆', 5 - $item->review->rating) }}</span>
                                        @if ($item->review->comment)<span style="font-size:13.5px">{{ $item->review->comment }}</span>@endif
                                        @if ($item->review->reply)
                                            <div class="fx-reply"><b>Balasan {{ $order->store->name }}:</b><br>{{ $item->review->reply }}</div>
                                        @endif
                                    @elseif ($item->product_id)
                                        <form method="POST" action="{{ route('orders.review', $order) }}" class="fx-form">
                                            @csrf
                                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                                            <div class="fx-star-input" role="radiogroup" aria-label="Rating {{ $item->product_name }}">
                                                @for ($i = 5; $i >= 1; $i--)
                                                    <input type="radio" id="r{{ $item->id }}-{{ $i }}" name="rating" value="{{ $i }}" required>
                                                    <label for="r{{ $item->id }}-{{ $i }}" title="{{ $i }} bintang">★</label>
                                                @endfor
                                            </div>
                                            <textarea name="komentar" class="fx-textarea" style="min-height:70px" maxlength="1000" placeholder="Ceritakan rasa & pelayanannya (opsional)"></textarea>
                                            <button type="submit" class="fx-btn sm green" style="justify-self:start">Kirim Ulasan</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <ul class="fx-list" style="margin-top:14px">
                    <li><span>Subtotal</span><b>{{ $rp($order->subtotal) }}</b></li>
                    @if ($order->discount)<li><span>Diskon {{ $order->promo_code }}</span><b style="color:#156137">-{{ $rp($order->discount) }}</b></li>@endif
                    <li><span>Biaya layanan</span><b>{{ $rp($order->service_fee) }}</b></li>
                    <li><span><strong>Total</strong></span><b>{{ $rp($order->total) }}</b></li>
                </ul>

                @if ($order->canBeCancelledByCustomer())
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" style="margin-top:14px" onsubmit="return confirm('Batalkan pesanan ini?')">
                        @csrf
                        <input type="hidden" name="alasan" value="Dibatalkan oleh pelanggan.">
                        <button type="submit" class="fx-btn ghost">Batalkan Pesanan</button>
                    </form>
                @endif
            </div>

            {{-- PENGADUAN / REFUND --}}
            <div class="fx-card">
                <h2>Pengaduan & Refund</h2>
                <p class="fx-muted">Ada kendala dengan pesanan? Ajukan pengaduan ke toko. Keputusan refund diambil oleh toko.</p>

                @foreach ($order->complaints as $c)
                    <div class="fx-reply" style="margin-top:12px">
                        <b>{{ $c->code }} · {{ $c->statusLabel() }}</b><br>
                        <strong>{{ $c->title }}</strong> — {{ $c->description }}
                        @if ($c->refund_amount)<br>Pengajuan refund: {{ $rp($c->refund_amount) }}@if ($c->status === 'refund_disetujui') · {{ $c->refundStatusLabel() }}@endif @endif
                        @if ($c->admin_response)<br><em>Tanggapan Admin: {{ $c->admin_response }}</em>@endif
                        @if ($c->evidenceExists())<br><a class="fx-link" href="{{ $c->evidenceUrl() }}" target="_blank" rel="noopener">Lihat bukti</a>@endif
                        @if ($c->seller_response)<br><em>Tanggapan toko: {{ $c->seller_response }}</em>@endif
                    </div>
                @endforeach

                @if ($order->canComplain())
                    <form method="POST" action="{{ route('orders.complain', $order) }}" enctype="multipart/form-data" class="fx-form" style="margin-top:14px">
                        @csrf
                        <div class="fx-field">
                            <label for="judul">Judul pengaduan</label>
                            <select id="judul" name="judul" class="fx-select" required>
                                <option>Pesanan tidak sesuai</option>
                                <option>Pesanan kurang / tidak lengkap</option>
                                <option>Kualitas makanan buruk</option>
                                <option>Pesanan terlambat</option>
                                <option>Lainnya</option>
                            </select>
                        </div>
                        <div class="fx-field">
                            <label for="deskripsi">Kronologi</label>
                            <textarea id="deskripsi" name="deskripsi" class="fx-textarea" required minlength="10" maxlength="2000" placeholder="Jelaskan kendala yang kamu alami">{{ old('deskripsi') }}</textarea>
                        </div>
                        <div class="fx-grid2">
                            <div class="fx-field">
                                <label for="refund">Nominal refund (opsional)</label>
                                <input id="refund" type="number" name="refund" min="0" max="{{ $order->total }}" class="fx-input" placeholder="0" value="{{ old('refund') }}">
                            </div>
                            <div class="fx-field">
                                <label for="bukti">Bukti (JPG/PNG/PDF, maks 2 MB)</label>
                                <input id="bukti" type="file" name="bukti" accept=".jpg,.jpeg,.png,.webp,.pdf" class="fx-input">
                            </div>
                        </div>
                        <button type="submit" class="fx-btn red" style="justify-self:start">Kirim Pengaduan</button>
                    </form>
                @elseif ($order->complaints->isEmpty())
                    <p class="fx-muted" style="margin-top:12px">Pengaduan dapat diajukan setelah pesanan diproses toko.</p>
                @endif
            </div>
        </div>

    </div>
</section>

@endsection
