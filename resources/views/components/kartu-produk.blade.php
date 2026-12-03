@if (!empty($href))<a href="{{ $href }}" class="product-card" style="display:block;color:inherit;text-decoration:none">@else<div class="product-card">@endif

    <div class="product-card-image">

        <img
            src="{{ $gambar }}"
            alt="{{ $nama }}"
            loading="lazy"
        >

        @if (!empty($badge))
            <span class="product-card-badge">
                {{ $badge }}
            </span>
        @endif

        <span class="product-card-category">
            {{ $kategori }}
        </span>

    </div>

    <div class="product-card-content">

        <h3>{{ $nama }}</h3>

        <p class="product-card-description">
            {{ $deskripsi }}
        </p>

        <div class="product-card-bottom">

            <div class="product-card-price">
                @if (!empty($harga_lama ?? null))
                    <span class="product-old-price">
                        Rp{{ number_format($harga_lama, 0, ',', '.') }}
                    </span>
                @endif

                <strong>
                    Rp{{ number_format($harga, 0, ',', '.') }}
                </strong>
            </div>

            <span class="product-card-arrow">↗</span>

        </div>

    </div>

@if (!empty($href))</a>@else</div>@endif
