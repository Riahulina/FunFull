@extends('layouts.seller')
@section('title', 'Pengajuan Refund - Seller Funfull')
@section('page_title', 'Refund & Pengaduan')
@section('page_subtitle', 'Tinjau pengaduan & pengajuan pengembalian dana pelanggan toko Anda')
@section('content')
<section class="ds-card" id="seller-refund">
    <div class="ds-toolbar" style="margin-bottom:18px;flex-wrap:wrap;gap:12px">
        <div class="ds-search"><input id="refund-search" type="search" placeholder="Cari kode atau pelanggan" aria-label="Cari refund"></div>
        <select id="refund-filter" aria-label="Status refund" style="padding:10px;border:1px solid #ddd;border-radius:10px"><option value="">Semua status</option><option>Menunggu keputusan</option><option>Refund disetujui</option><option>Refund ditolak</option><option>Selesai</option></select>
    </div>
    <div class="ds-table-wrap"><table class="ds-table"><thead><tr><th>Kode pengajuan</th><th>Pesanan</th><th>Pelanggan</th><th>Alasan</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="refund-rows"></tbody></table></div>
    <dialog id="refund-detail" style="border:1px solid #ddd;border-radius:16px;padding:24px;width:min(520px,90vw);margin:auto;color:#222"><h2 style="font-size:20px;font-weight:700;margin-bottom:16px">Detail pengajuan refund</h2><div id="refund-info"></div><form id="refund-form"><label for="refund-reason">Alasan keputusan</label><textarea id="refund-reason" required rows="3" style="display:block;width:100%;border:1px solid #ccc;border-radius:10px;padding:10px;margin:8px 0 16px"></textarea><div style="display:flex;flex-wrap:wrap;gap:8px"><button class="ds-btn ds-btn-green" type="submit" value="Refund disetujui">Setujui Refund</button><button class="ds-btn ds-btn-outline" type="submit" value="Refund ditolak">Tolak Refund</button><button class="ds-btn ds-btn-green" type="submit" value="Selesai" id="refund-done">Tandai Selesai</button></div></form><button class="ds-btn ds-btn-outline" id="refund-close" type="button" style="margin-top:16px">Tutup</button></dialog>
</section>

{{-- PENGADUAN KE ADMIN --}}
@php
    $sellerComplaints = auth()->user()->store->complaints()->where('reporter_type', 'seller')->with('order')->latest()->get();
    $topics = \App\Http\Controllers\Seller\ComplaintController::TOPICS;
    $tone = ['baru' => 'orange', 'ditinjau' => 'blue', 'selesai' => 'green'];
@endphp
<div class="ds-grid-2">
    <section class="ds-card">
        <div class="ds-card-head">
            <div>
                <h3 class="ds-card-title">Ajukan Pengaduan ke Admin</h3>
                <p class="ds-card-sub">Laporkan kendala transaksi, pelanggan bermasalah, atau masalah aplikasi</p>
            </div>
        </div>
        <form class="ds-form-grid" method="POST" action="{{ route('seller.complaints.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="ds-field">
                <label class="ds-label" for="cJudul">Topik</label>
                <select class="ds-select" id="cJudul" name="judul">
                    @foreach ($topics as $t)<option @selected(old('judul') === $t)>{{ $t }}</option>@endforeach
                </select>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="cOrder">Kode pesanan (opsional)</label>
                <input class="ds-input" id="cOrder" name="pesanan" value="{{ old('pesanan') }}" placeholder="FO-...">
            </div>
            <div class="ds-field is-full">
                <label class="ds-label" for="cDesc">Kronologi</label>
                <textarea class="ds-textarea" id="cDesc" name="deskripsi" required minlength="10" maxlength="2000">{{ old('deskripsi') }}</textarea>
            </div>
            <div class="ds-field is-full">
                <label class="ds-label" for="cBukti">Lampiran (JPG/PNG/PDF, maks 2 MB)</label>
                <input class="ds-input" id="cBukti" name="bukti" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf">
            </div>
            <div class="ds-field is-full" style="display:flex;justify-content:flex-end">
                <button type="submit" class="ds-btn ds-btn-primary">Kirim ke Admin</button>
            </div>
        </form>
    </section>

    <section class="ds-card">
        <div class="ds-card-head">
            <div>
                <h3 class="ds-card-title">Riwayat Pengaduan ke Admin</h3>
                <p class="ds-card-sub">{{ $sellerComplaints->count() }} pengaduan</p>
            </div>
        </div>
        <div style="display:grid;gap:10px">
            @forelse ($sellerComplaints as $c)
                <div style="padding:12px 14px;border-radius:14px;background:var(--ds-cream-soft);font-size:13.5px">
                    <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap">
                        <strong>{{ $c->code }} · {{ $c->title }}</strong>
                        <span class="ds-pill is-{{ $tone[$c->status] ?? 'yellow' }}">{{ $c->statusLabel() }}</span>
                    </div>
                    <p class="ds-cell-sub">{{ $c->created_at->translatedFormat('d M Y H.i') }}@if ($c->order) · #{{ $c->order->code }}@endif</p>
                    <p style="margin-top:6px">{{ $c->description }}</p>
                    @if ($c->evidenceExists())<a href="{{ $c->evidenceUrl() }}" target="_blank" rel="noopener" style="font-weight:700;color:var(--ds-orange)">Lihat lampiran</a>@endif
                    @if ($c->admin_response)
                        <div style="margin-top:8px;padding:10px;border-radius:10px;background:#fff;border:1px solid var(--ds-line)"><b style="color:var(--ds-green)">Tanggapan Admin:</b> {{ $c->admin_response }}</div>
                    @endif
                </div>
            @empty
                <p class="ds-card-sub">Belum ada pengaduan ke Admin.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/seller-refund.js') }}" defer></script>
@endpush
