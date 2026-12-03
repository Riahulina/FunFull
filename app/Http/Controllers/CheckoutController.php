<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout) {}

    public function details(Request $request)
    {
        $preview = $this->checkout->preview(session('checkout.promo_code'));
        if ($preview['lines']->isEmpty()) {
            return redirect('/keranjang')->withErrors(['cart' => 'Keranjang kosong atau menu tidak tersedia.']);
        }

        $user = $request->user();
        $form = session('checkout', []) + [
            'customer_name' => $user->name, 'customer_phone' => $user->phone,
            'order_type' => 'pickup', 'address' => '', 'note' => '', 'promo_code' => '',
        ];

        return view('pages.data-pemesanan', compact('preview', 'form'));
    }

    public function storeDetails(Request $request)
    {
        $data = $request->validate([
            'nama_pemesan' => 'required|string|max:255',
            'telepon_pemesan' => ['required', 'string', 'max:32', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'tipe_pemesan' => ['required', Rule::in(['delivery', 'pickup'])],
            'alamat' => 'required_if:tipe_pemesan,delivery|nullable|string|max:500',
            'catatan' => 'nullable|string|max:500',
            'kode_promo' => 'nullable|string|max:40',
        ], [
            'alamat.required_if' => 'Alamat wajib diisi untuk pesanan Delivery.',
            'telepon_pemesan.regex' => 'Nomor telepon tidak valid.',
        ]);

        $promoCode = trim((string) ($data['kode_promo'] ?? ''));
        if ($promoCode !== '') {
            $promo = $this->checkout->findPromo($promoCode);
            if (! $promo) {
                throw ValidationException::withMessages(['kode_promo' => 'Kode promo tidak ditemukan atau sudah tidak berlaku.']);
            }
            $preview = $this->checkout->preview($promo->code);
            if ($preview['discount'] <= 0) {
                $min = $promo->min_order ? ' (minimal belanja Rp'.number_format($promo->min_order, 0, ',', '.').')' : '';
                throw ValidationException::withMessages(['kode_promo' => $promo->isPlatform()
                    ? 'Belanjaanmu belum memenuhi syarat kode promo ini'.$min.'.'
                    : 'Kode promo hanya berlaku untuk menu dari '.$promo->store->name.$min.'.']);
            }
            $promoCode = $promo->code;
        }

        session(['checkout' => [
            'customer_name' => $data['nama_pemesan'],
            'customer_phone' => $data['telepon_pemesan'],
            'order_type' => $data['tipe_pemesan'],
            'address' => $data['alamat'] ?? null,
            'note' => $data['catatan'] ?? null,
            'promo_code' => $promoCode ?: null,
        ]]);

        return redirect('/pembayaran');
    }

    public function payment()
    {
        if (! session()->has('checkout')) {
            return redirect('/data-pemesanan');
        }
        $preview = $this->checkout->preview(session('checkout.promo_code'));
        if ($preview['lines']->isEmpty()) {
            return redirect('/keranjang')->withErrors(['cart' => 'Keranjang kosong atau menu tidak tersedia.']);
        }
        return view('pages.pembayaran', ['preview' => $preview, 'checkout' => session('checkout')]);
    }

    public function place(Request $request)
    {
        $data = $request->validate(['metode_pembayaran' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))]]);
        $checkout = session('checkout');
        if (! $checkout) {
            return redirect('/data-pemesanan');
        }

        try {
            $orders = $this->checkout->place($request->user(), $checkout, $data['metode_pembayaran']);
        } catch (ValidationException $e) {
            return redirect('/keranjang')->withErrors($e->errors());
        }

        session()->forget('checkout');

        $payment = $orders->first()->payment;
        if ($payment && ! $payment->isCod()) {
            // halaman pembayaran: tombol bayar dari gateway (payment_url/token) + status & batas waktu
            return redirect()->route('payments.show', $payment)->with('order_success', $orders->pluck('code')->all());
        }
        return redirect('/riwayat-pesanan')->with('order_success', $orders->pluck('code')->all());
    }
}
