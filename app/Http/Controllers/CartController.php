<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index()
    {
        $lines = $this->cart->lines();
        return view('pages.keranjang', [
            'keranjang' => $lines,
            'summary' => $this->cart->summary(),
            'biayaLayanan' => Setting::serviceFee(),
        ]);
    }

    public function data()
    {
        return response()->json($this->cart->summary());
    }

    public function add(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|integer', 'qty' => 'nullable|integer|min:1|max:50']);
        $product = Product::with('store', 'activeFlashSale')->findOrFail($data['product_id']);

        if (! $product->isOrderable() || $product->moderation_status === 'disembunyikan') {
            return $this->respond($request, 'Menu sedang tidak tersedia.', 422);
        }
        $this->cart->add($product, $data['qty'] ?? 1);

        return $this->respond($request, $product->name.' ditambahkan ke keranjang');
    }

    public function update(Request $request, int $product)
    {
        $data = $request->validate(['qty' => 'required|integer|min:0|max:50']);
        $this->cart->set($product, $data['qty']);
        return $this->respond($request, 'Keranjang diperbarui');
    }

    public function destroy(Request $request, int $product)
    {
        $this->cart->remove($product);
        return $this->respond($request, 'Menu dihapus dari keranjang');
    }

    private function respond(Request $request, string $message, int $status = 200)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message] + $this->cart->summary(), $status);
        }
        return $status >= 400 ? back()->withErrors(['cart' => $message]) : back()->with('status', $message);
    }
}
