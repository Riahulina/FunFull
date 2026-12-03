<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Keranjang berbasis session (bisa dipakai tamu). Isi session: [product_id => qty].
 * Harga SELALU dihitung ulang dari database, bukan dari browser.
 */
class CartService
{
    private const KEY = 'funfull_cart';
    public const MAX_QTY = 50;

    public function raw(): array
    {
        return array_filter((array) session(self::KEY, []), fn($q) => (int) $q > 0);
    }

    public function add(Product $product, int $qty = 1): void
    {
        $cart = $this->raw();
        $cart[$product->id] = min(self::MAX_QTY, ($cart[$product->id] ?? 0) + max(1, $qty));
        session([self::KEY => $cart]);
    }

    public function set(int $productId, int $qty): void
    {
        $cart = $this->raw();
        if ($qty <= 0) unset($cart[$productId]);
        else $cart[$productId] = min(self::MAX_QTY, $qty);
        session([self::KEY => $cart]);
    }

    public function remove(int $productId): void
    {
        $this->set($productId, 0);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    /**
     * Baris keranjang tervalidasi. Produk yang tidak bisa dipesan tetap dikembalikan dengan pesan $line->issue.
     *
     * @return Collection<int, object>
     */
    public function lines(): Collection
    {
        $raw = $this->raw();
        if (! $raw) return collect();

        $products = Product::with(['store', 'category', 'activeFlashSale'])->whereIn('id', array_keys($raw))->get()->keyBy('id');
        $lines = collect();
        $dirty = false;

        foreach ($raw as $id => $qty) {
            $p = $products->get($id);
            if (! $p) {
                unset($raw[$id]);
                $dirty = true;
                continue;
            }

            $issue = null;
            $qty = (int) $qty;
            if (! $p->isOrderable()) {
                $issue = $p->store && ! $p->store->is_open ? 'Toko sedang tutup' : 'Menu sedang tidak tersedia';
            } elseif ($qty > $p->stock) {
                $qty = $p->stock;
                $raw[$id] = $qty;
                $dirty = true;
                $issue = 'Jumlah disesuaikan dengan stok';
            }

            $flash = $p->activeFlashSale;
            $price = $p->price;
            if ($flash && $flash->remaining() > 0) {
                $limit = min($flash->remaining(), $flash->max_per_order);
                if ($qty > $limit) {
                    $qty = $limit;
                    $raw[$id] = $qty;
                    $dirty = true;
                    $issue = 'Flash sale maksimal ' . $limit . ' porsi per pesanan';
                }
                $price = $flash->flash_price;
            } else {
                $flash = null;
            }

            $lines->push((object) [
                'id' => $p->id,
                'product' => $p,
                'store' => $p->store,
                'name' => $p->name,
                'image' => $p->imageUrl(),
                'qty' => $qty,
                'price' => $price,
                'normal_price' => $p->price,
                'flash' => $flash,
                'subtotal' => $price * $qty,
                'issue' => $issue,
                'orderable' => $p->isOrderable() && $qty > 0,
            ]);
        }

        if ($dirty) session([self::KEY => array_filter($raw)]);

        return $lines;
    }

    /** Ringkasan untuk JSON (mini cart katalog). */
    public function summary(): array
    {
        $lines = $this->lines();
        $orderable = $lines->where('orderable', true);
        $stores = $orderable->pluck('store.id')->unique()->count();

        return [
            'items' => $lines->map(fn($l) => [
                'id' => $l->id,
                'name' => $l->name,
                'img' => $l->image,
                'qty' => $l->qty,
                'price' => $l->price,
                'subtotal' => $l->subtotal,
                'store' => $l->store?->name,
                'flash' => (bool) $l->flash,
                'issue' => $l->issue,
                'orderable' => $l->orderable,
            ])->values(),
            'count' => $lines->sum('qty'),
            'subtotal' => $orderable->sum('subtotal'),
            'service_fee' => $stores * Setting::serviceFee(),
            'total' => $orderable->sum('subtotal') + $stores * Setting::serviceFee(),
            'stores' => $stores,
        ];
    }
}
