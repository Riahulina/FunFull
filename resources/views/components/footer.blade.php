
<footer class="funfull-footer">
    <div class="container">
        <div class="footer-main">

            {{-- Brand --}}
            <div class="footer-brand">
                <a href="/" class="footer-logo">
                    Fun<span>full</span>
                    <span class="footer-logo-dot"></span>
                </a>

                <p class="footer-description">
                    {{ $platform['deskripsi'] ?? 'Temukan makanan favoritmu dan nikmati pengalaman pesan makanan yang mudah, praktis, dan menyenangkan.' }}
                </p>

                <div class="footer-social">
                    @foreach (['instagram' => 'ig', 'facebook' => 'f', 'tiktok' => 'tk'] as $key => $short)
                        @if (!empty($platform[$key]))
                            <a href="{{ $platform[$key] }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($key) }}">{{ $short }}</a>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Navigasi --}}
            <div class="footer-column">
                <h4>Jelajahi</h4>
                <a href="/">Beranda</a>
                <a href="/katalog-menu">Katalog Menu</a>
                <a href="/promo">Promo &amp; Flash Sale</a>
                <a href="/riwayat-pesanan">Pesanan Saya</a>
            </div>

            {{-- Bantuan --}}
            <div class="footer-column">
                <h4>Bantuan</h4>
                <a href="/keranjang">Keranjang</a>
                <a href="/lacak-pesanan">Lacak Pesanan</a>
                <a href="/profil#ulasan-platform">Beri Ulasan Funfull</a>
                <a href="/daftar-seller">Gabung Jadi Seller</a>
            </div>

            {{-- Kontak --}}
            <div class="footer-column footer-contact">
                <h4>Hubungi Kami</h4>
                <p>Butuh bantuan terkait pesananmu?</p>
                <a href="mailto:{{ $platform['email'] ?? 'hello@funfull.com' }}">
                    {{ $platform['email'] ?? 'hello@funfull.com' }}
                </a>
                @if (!empty($platform['telepon']))
                    <p>{{ $platform['telepon'] }}</p>
                @endif
                <p class="footer-contact-note">
                    Senang bisa melayani makanan favoritmu!
                </p>
            </div>

        </div>

        <div class="footer-bottom">
            <p>© {{ date('Y') }} {{ $platform['nama'] ?? 'Funfull' }}. All rights reserved. · <a href="/syarat-ketentuan">Syarat &amp; Ketentuan</a> · <a href="/kebijakan-privasi">Kebijakan Privasi</a></p>

            <p>Dibuat dengan <span>♥</span> untuk pecinta makanan.</p>
        </div>
    </div>
</footer>