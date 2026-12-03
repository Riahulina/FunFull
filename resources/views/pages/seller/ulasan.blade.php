@extends('layouts.seller')

@section('title', 'Ulasan Pelanggan - Seller Funfull')
@section('page_title', 'Ulasan Pelanggan')
@section('page_subtitle', 'Lihat rating dan berikan balasan atas ulasan pelanggan')

@section('content')
{{-- Data dari Seller\ReviewController@index --}}
<section class="ds-grid-2">
    <div class="ds-card" style="display:flex;align-items:center;gap:24px;flex-wrap:wrap;">
        <div style="text-align:center;min-width:130px;padding:10px 18px;border-radius:20px;background:var(--ds-yellow-soft);">
            <p style="font-size:36px;font-weight:800;line-height:1.1;color:var(--ds-ink);">{{ $avg }}</p>
            <p style="color:#D97706;font-size:16px;letter-spacing:2px;margin:4px 0;">{{ str_repeat('★', (int) round((float) $avg)) }}{{ str_repeat('☆', 5 - (int) round((float) $avg)) }}</p>
            <small style="font-weight:600;color:var(--ds-mut);">{{ number_format($total, 0, ',', '.') }} ulasan</small>
        </div>

        <div style="flex:1;min-width:220px;display:grid;gap:8px;">
            @foreach ($dist as $bar)
                <div style="display:flex;align-items:center;gap:10px;font-size:12.5px;font-weight:700;">
                    <span style="width:32px;">{{ $bar[0] }}</span>
                    <div class="ds-progress"><span style="width:{{ $bar[1] }}%"></span></div>
                    <span style="width:36px;text-align:right;color:var(--ds-mut);">{{ $bar[1] }}%</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="ds-card" style="display:grid;gap:12px;align-content:center;">
        <h3 class="ds-card-title">Ringkasan Respons Toko</h3>
        <p class="ds-card-sub">Membalas ulasan membantu meningkatkan kepercayaan pelanggan baru. Ulasan tidak pantas bisa dilaporkan ke Admin.</p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <span class="ds-pill is-green">{{ $replyRate }}% Ulasan Terbalas</span>
            <span class="ds-pill is-orange">{{ $unreplied }} Menunggu Balasan</span>
        </div>
    </div>
</section>

<section class="ds-card">
    <div class="ds-card-head">
        <div class="ds-tabs" role="tablist">
            <button type="button" class="ds-tab is-active" onclick="filterReviews(this, 'all')">Semua Ulasan</button>
            <button type="button" class="ds-tab" onclick="filterReviews(this, 'unreplied')">Perlu Balasan</button>
            <button type="button" class="ds-tab" onclick="filterReviews(this, '5')">5 Bintang</button>
            <button type="button" class="ds-tab" onclick="filterReviews(this, 'low')">≤ 3 Bintang</button>
        </div>
    </div>

    <div style="display:grid;gap:14px;" id="reviewList">
        @forelse ($reviews as $rev)
            <article
                class="ds-card"
                style="padding:18px;background:var(--ds-cream-soft);box-shadow:none;"
                data-rating="{{ $rev->rating }}"
                data-replied="{{ $rev->reply ? 'yes' : 'no' }}"
            >
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="ds-ava">{{ strtoupper(mb_substr($rev->user->name, 0, 2)) }}</div>
                        <div>
                            <p class="ds-cell-title">{{ $rev->user->name }}</p>
                            <p class="ds-cell-sub">Menu: <strong>{{ $rev->product?->name ?? $rev->orderItem?->product_name }}</strong> · {{ $rev->created_at->translatedFormat('d M Y') }}</p>
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                        @if ($rev->status === 'dilaporkan')
                            <span class="ds-pill is-red">Dilaporkan ke Admin</span>
                        @endif
                        <span class="ds-pill is-yellow">{{ str_repeat('★', $rev->rating) }} ({{ $rev->rating }}.0)</span>
                    </div>
                </div>

                <p style="margin-top:12px;font-size:14px;">{{ $rev->comment ?: '(Tanpa komentar)' }}</p>

                @if ($rev->reply)
                    <div style="margin-top:12px;padding:12px 14px;border-radius:14px;background:#fff;border:1px solid var(--ds-line);">
                        <p style="font-size:12px;font-weight:700;color:var(--ds-green);">Balasan {{ $store->name }}:</p>
                        <p style="font-size:13px;color:var(--ds-mut);margin-top:2px;">{{ $rev->reply }}</p>
                    </div>
                @else
                    <form style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap;" data-reply-url="{{ route('seller.reviews.reply', $rev) }}" onsubmit="return submitReply(event, this)">
                        <input class="ds-input" style="flex:1;min-width:220px;" type="text" maxlength="1000" placeholder="Tulis balasan ramah untuk {{ $rev->user->name }}..." required>
                        <button type="submit" class="ds-btn ds-btn-green ds-btn-sm">Kirim Balasan</button>
                    </form>
                @endif

                @if ($rev->status === 'tayang')
                    <form method="POST" action="{{ route('seller.reviews.report', $rev) }}" style="margin-top:10px" onsubmit="return askReport(this)">
                        @csrf
                        <input type="hidden" name="alasan">
                        <button type="submit" class="ds-btn ds-btn-outline ds-btn-sm">Laporkan ke Admin</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="ds-card-sub">Belum ada ulasan dari pelanggan.</p>
        @endforelse
    </div>
</section>
@endsection

@push('scripts')
<script>
    const STORE_NAME = @json($store->name);

    function filterReviews(btn, mode) {
        btn.closest('.ds-tabs').querySelectorAll('.ds-tab').forEach(t => t.classList.remove('is-active'));
        btn.classList.add('is-active');
        document.querySelectorAll('#reviewList > article').forEach(function (card) {
            const r = parseInt(card.dataset.rating, 10);
            if (mode === 'all') card.hidden = false;
            else if (mode === 'unreplied') card.hidden = card.dataset.replied !== 'no';
            else if (mode === 'low') card.hidden = r > 3;
            else card.hidden = card.dataset.rating !== mode;
        });
    }

    function askReport(form) {
        const reason = prompt('Alasan melaporkan ulasan ini (min. 5 karakter):');
        if (!reason || reason.trim().length < 5) return false;
        form.querySelector('[name="alasan"]').value = reason.trim();
        return true;
    }

    function submitReply(e, form) {
        e.preventDefault();
        const input = form.querySelector('input');
        const text = input.value.trim();
        if (!text) return false;
        const btn = form.querySelector('button');
        btn.disabled = true;
        ff.request(form.dataset.replyUrl, { method: 'POST', body: { balasan: text } }).then(function (res) {
            const box = document.createElement('div');
            box.style.cssText = 'margin-top:12px;padding:12px 14px;border-radius:14px;background:#fff;border:1px solid var(--ds-line);';
            box.innerHTML = '<p style="font-size:12px;font-weight:700;color:var(--ds-green);"></p><p style="font-size:13px;color:var(--ds-mut);margin-top:2px;"></p>';
            box.querySelector('p').textContent = 'Balasan ' + STORE_NAME + ':';
            box.querySelector('p:last-child').textContent = res.reply;
            form.closest('article').dataset.replied = 'yes';
            form.replaceWith(box);
            funfullToast(res.message);
        }).catch(function (err) { btn.disabled = false; funfullToast(err.message); });
        return false;
    }
</script>
@endpush
