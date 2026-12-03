{{-- Ringkasan pesanan checkout. $preview = CheckoutService::preview(), $cta = label tombol submit --}}
@php $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.'); @endphp
<aside class="ff-card ff-sum">
    <div class="ff-sum-head">
        <h2>Ringkasan Pesanan</h2>
        <span>{{ $preview['groups']->count() }} toko</span>
    </div>

    @foreach ($preview['groups'] as $group)
        <p class="fx-muted" style="margin:10px 0 2px;font-weight:700">{{ $group->store->name }}</p>
        @foreach ($group->items as $item)
            <div class="ff-sum-item">
                <img src="{{ $item->image }}" alt="{{ $item->name }}">
                <p>{{ $item->flash ? '⚡ ' : '' }}{{ $item->name }} x{{ $item->qty }}</p>
                <b>{{ $rp($item->subtotal) }}</b>
            </div>
        @endforeach
        @if ($group->discount > 0)
            <div class="ff-row" style="color:#156137"><span>Diskon promo</span><b>-{{ $rp($group->discount) }}</b></div>
        @endif
    @endforeach

    <div class="ff-sum-rows">
        <div class="ff-row">
            <span>Subtotal ({{ $preview['count'] }} item)</span>
            <b>{{ $rp($preview['subtotal']) }}</b>
        </div>

        @if ($preview['discount'] > 0)
            <div class="ff-row">
                <span>Diskon ({{ $preview['promo']?->code }})</span>
                <b style="color:#156137">-{{ $rp($preview['discount']) }}</b>
            </div>
        @endif

        <div class="ff-row">
            <span>Biaya Layanan</span>
            <b>{{ $rp($preview['service_fee']) }}</b>
        </div>
    </div>

    <div class="ff-sum-total">
        <span>Total Pembayaran</span>
        <b>{{ $rp($preview['total']) }}</b>
    </div>

    <button type="submit" class="ff-cta" @isset($ctaId) id="{{ $ctaId }}" @endisset>
        {{ $cta }}
        <svg class="ff-ico" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
    </button>
</aside>
