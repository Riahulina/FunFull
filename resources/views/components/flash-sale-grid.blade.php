{{-- Grid kartu flash sale. $items = koleksi App\Models\FlashSale (sedang berjalan) --}}
<div class="fx-flash-grid">
    @foreach ($items as $fs)
        @php
            $p = $fs->product;
            $pct = $p->price > 0 ? (int) round((1 - $fs->flash_price / $p->price) * 100) : 0;
            $soldPct = $fs->quota > 0 ? min(100, round($fs->sold / $fs->quota * 100)) : 0;
            $orderable = $p->isOrderable();
        @endphp
        <article class="fx-fcard" data-flash-card>
            <a href="{{ route('menu.show', $p) }}" class="fx-fcard-img">
                <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy" onerror="this.remove()">
                <span class="fx-off">-{{ $pct }}%</span>
            </a>
            <div class="fx-fcard-body">
                <a href="{{ route('menu.show', $p) }}" style="text-decoration:none"><h3>{{ $p->name }}</h3></a>
                <span class="fx-store">{{ $p->store->name }}</span>
                <div class="fx-price">
                    <strong>Rp{{ number_format($fs->flash_price, 0, ',', '.') }}</strong>
                    <del>Rp{{ number_format($p->price, 0, ',', '.') }}</del>
                </div>
                <div class="fx-bar" title="{{ $fs->sold }} dari {{ $fs->quota }} terjual"><span style="width:{{ $soldPct }}%"></span></div>
                <div class="fx-fcard-foot">
                    <span class="fx-muted">Sisa {{ $fs->remaining() }} · <span data-countdown="{{ $fs->ends_at->toIso8601String() }}">--:--:--</span></span>
                    <button type="button" class="fx-btn sm" data-add-cart="{{ $p->id }}" @disabled(!$orderable)>
                        {{ $orderable ? '+ Keranjang' : 'Tutup' }}
                    </button>
                </div>
            </div>
        </article>
    @endforeach
</div>
