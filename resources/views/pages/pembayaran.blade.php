@extends('layouts.app')

@section('title', 'Pembayaran - Funfull')

@section('content')

    @php
        // $preview & $checkout dari CheckoutController@payment.
        // Non-COD: pesanan dibuat berstatus "menunggu pembayaran", lalu pelanggan diarahkan ke /tagihan/{kode} untuk membayar lewat payment gateway.
        // COD: langsung diteruskan ke toko, bayar di tempat.
    @endphp

    <section class="ff-page">
        <div class="container">

            {{-- STEPPER --}}
            <div class="ff-steps">
                <div class="ff-step is-on"><span class="ff-step-n">1</span> Keranjang</div>
                <div class="ff-step is-on"><span class="ff-step-n">2</span> Data Pemesanan</div>
                <div class="ff-step is-on"><span class="ff-step-n">3</span> Pembayaran</div>
            </div>

            <form class="ff-layout" method="POST" action="{{ route('checkout.place') }}" id="paymentForm">
                @csrf

                {{-- METODE PEMBAYARAN --}}
                <div>

                    <h1 class="ff-h2">Pilih Metode Pembayaran</h1>

                    <div class="fx-alert info">
                        {{ $checkout['customer_name'] }} · {{ $checkout['customer_phone'] }} ·
                        {{ $checkout['order_type'] === 'delivery' ? 'Delivery ke ' . $checkout['address'] : 'Pick Up di toko' }}
                        <a href="/data-pemesanan" class="fx-link" style="margin-left:6px">Ubah</a>
                    </div>

                    <div class="ff-pay-list">

                        {{-- TRANSFER BANK --}}
                        <div class="ff-pay-group">
                            <button type="button" class="ff-pay-head" data-toggle="grup-bank" aria-expanded="true">
                                <svg class="ff-ico lead" viewBox="0 0 24 24">
                                    <path d="M3 21h18" />
                                    <path d="M5 21V10M9.5 21V10M14.5 21V10M19 21V10" />
                                    <path d="M2 10l10-7 10 7z" />
                                </svg>
                                Transfer Bank
                                <svg class="ff-ico caret" viewBox="0 0 24 24">
                                    <polyline points="18 15 12 9 6 15" />
                                </svg>
                            </button>

                            <div class="ff-pay-body" id="grup-bank">
                                <label class="ff-pay-opt">
                                    <input type="radio" name="metode_pembayaran" value="bca" checked>
                                    <span class="ff-pay-face">
                                        <span class="ff-logo bca">BCA</span>
                                        <span class="ff-radio"></span>
                                    </span>
                                </label>

                                <label class="ff-pay-opt">
                                    <input type="radio" name="metode_pembayaran" value="bri">
                                    <span class="ff-pay-face">
                                        <span class="ff-logo bri">BRI</span>
                                        <span class="ff-radio"></span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        {{-- E-WALLET --}}
                        <div class="ff-pay-group">
                            <button type="button" class="ff-pay-head" data-toggle="grup-ewallet" aria-expanded="true">
                                <svg class="ff-ico lead" viewBox="0 0 24 24">
                                    <rect x="2" y="6" width="20" height="14" rx="3" />
                                    <path d="M2 10h20" />
                                    <path d="M16 15h2" />
                                    <path d="M5 6l11-3 1 3" />
                                </svg>
                                E-Wallet
                                <svg class="ff-ico caret" viewBox="0 0 24 24">
                                    <polyline points="18 15 12 9 6 15" />
                                </svg>
                            </button>

                            <div class="ff-pay-body" id="grup-ewallet">
                                <label class="ff-pay-opt">
                                    <input type="radio" name="metode_pembayaran" value="dana">
                                    <span class="ff-pay-face">
                                        <span class="ff-logo dana">DANA</span>
                                        <span class="ff-radio"></span>
                                    </span>
                                </label>

                                <label class="ff-pay-opt">
                                    <input type="radio" name="metode_pembayaran" value="shopeepay">
                                    <span class="ff-pay-face">
                                        <span class="ff-logo spay">ShopeePay</span>
                                        <span class="ff-radio"></span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        {{-- QRIS --}}
                        <label class="ff-pay-opt ff-pay-row">
                            <input type="radio" name="metode_pembayaran" value="qris">
                            <span class="ff-pay-face">
                                <span class="ff-pay-row-main">
                                    <svg class="ff-ico lead" viewBox="0 0 24 24">
                                        <rect x="3" y="3" width="7" height="7" rx="1" />
                                        <rect x="14" y="3" width="7" height="7" rx="1" />
                                        <rect x="3" y="14" width="7" height="7" rx="1" />
                                        <path d="M14 14h3v3h-3zM20 14v3M14 20h3M20 20h1" />
                                    </svg>
                                    <strong>QRIS <em>(Semua E-Wallet)</em></strong>
                                </span>
                                <span class="ff-radio"></span>
                            </span>
                        </label>

                        {{-- COD --}}
                        <label class="ff-pay-opt ff-pay-row">
                            <input type="radio" name="metode_pembayaran" value="cod">
                            <span class="ff-pay-face">
                                <span class="ff-pay-row-main">
                                    <svg class="ff-ico lead" viewBox="0 0 24 24">
                                        <rect x="2" y="6" width="20" height="12" rx="2" />
                                        <circle cx="12" cy="12" r="3" />
                                        <path d="M6 12h.01M18 12h.01" />
                                    </svg>
                                    <span>
                                        <strong>Bayar di Tempat (COD)</strong>
                                        <small>Bayar langsung saat pesanan diambil</small>
                                    </span>
                                </span>
                                <span class="ff-radio"></span>
                            </span>
                        </label>

                    </div>

                    <a href="/data-pemesanan" class="ff-back">
                        <svg class="ff-ico" viewBox="0 0 24 24">
                            <line x1="19" y1="12" x2="5" y2="12" />
                            <polyline points="12 19 5 12 12 5" />
                        </svg>
                        Kembali ke Data Pemesanan
                    </a>

                </div>

                {{-- RINGKASAN PESANAN --}}
                @include('components.order-summary', [
                    'preview' => $preview,
                    'cta' => 'Bayar Sekarang',
                    'ctaId' => 'confirmPayment',
                ])

            </form>
        </div>
    </section>

    {{-- MODAL KONFIRMASI PESANAN --}}
    <div class="ff-modal" id="paymentModal" role="dialog" aria-modal="true" aria-labelledby="paymentModalTitle">
        <div class="ff-modal-box">
            <div class="ff-modal-ico">
                <svg class="ff-ico" viewBox="0 0 24 24">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </div>

            <h2 id="paymentModalTitle">Konfirmasi Pesanan</h2>

            <p>
                Pesanan akan dibuat dan dikirim ke toko. Untuk metode non-COD, kamu
                akan diarahkan ke halaman tagihan untuk menyelesaikan pembayaran
                secara online sebelum batas waktu berakhir.
            </p>

            <button type="button" class="ff-cta" id="submitPayment">Ya, Buat Pesanan</button>

            <button type="button" class="ff-modal-close" id="closePaymentModal">Batal</button>
        </div>
    </div>

    <style>
        /* Pastikan tombol konfirmasi di modal selalu terlihat */
        #paymentModal #submitPayment {
            display: block;
            width: 100%;
            margin: 18px 0 8px;
            padding: 14px 20px;
            border: 0;
            border-radius: 14px;
            background: #F97316;
            color: #fff;
            font-weight: 800;
            font-size: 16px;
            cursor: pointer;
            opacity: 1;
            visibility: visible;
        }

        #paymentModal #submitPayment:hover {
            background: #EA580C;
        }

        #paymentModal #submitPayment:disabled {
            opacity: .7;
            cursor: wait;
        }
    </style>

@endsection



@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Buka / tutup grup metode pembayaran
            document.querySelectorAll('.ff-pay-head').forEach(function(head) {
                head.addEventListener('click', function() {
                    const body = document.getElementById(head.dataset.toggle);
                    const open = head.getAttribute('aria-expanded') === 'true';

                    head.setAttribute('aria-expanded', open ? 'false' : 'true');
                    body.hidden = open;
                });
            });

            // Modal konfirmasi
            const modal = document.getElementById('paymentModal');

            document.getElementById('confirmPayment').addEventListener('click', function(e) {
                e.preventDefault();
                modal.classList.add('is-open');
            });

            document.getElementById('submitPayment').addEventListener('click', function() {
                this.disabled = true;
                this.textContent = 'Memproses...';
                document.getElementById('paymentForm').submit();
            });

            document.getElementById('closePaymentModal').addEventListener('click', function() {
                modal.classList.remove('is-open');
            });

            modal.addEventListener('click', function(event) {
                if (event.target === modal) modal.classList.remove('is-open');
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') modal.classList.remove('is-open');
            });
        });
    </script>
@endpush
