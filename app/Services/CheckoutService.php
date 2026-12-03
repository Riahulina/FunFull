<?php

namespace App\Services;

use App\Models\FlashSale;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Activity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Membuat pesanan dari keranjang. Satu checkout dipecah per toko (marketplace multi-vendor).
 * Pembayaran dibuat lewat PaymentService (satu payment per checkout).
 */
class CheckoutService
{
    public function __construct(private CartService $cart) {}

    /** Hitung pratinjau pesanan per toko (untuk halaman data pemesanan & pembayaran). */
    public function preview(?string $promoCode = null): array
    {
        $lines = $this->cart->lines()->where('orderable', true);
        $promo = $promoCode ? $this->findPromo($promoCode) : null;
        $fee = Setting::serviceFee();

        $byStore = $lines->groupBy(fn ($l) => $l->store->id);
        $discounts = $promo ? self::allocateDiscount($promo, $byStore->map(fn ($items) => (int) $items->sum('subtotal'))->all()) : [];

        $groups = $byStore->map(function (Collection $items, $storeId) use ($discounts, $fee) {
            $store = $items->first()->store;
            $subtotal = $items->sum('subtotal');
            $discount = $discounts[$storeId] ?? 0;
            return (object) [
                'store' => $store, 'items' => $items->values(), 'subtotal' => $subtotal,
                'discount' => $discount, 'service_fee' => $fee, 'total' => $subtotal - $discount + $fee,
            ];
        })->values();

        return [
            'groups' => $groups,
            'lines' => $lines->values(),
            'count' => $lines->sum('qty'),
            'subtotal' => $groups->sum('subtotal'),
            'discount' => $groups->sum('discount'),
            'service_fee' => $groups->sum('service_fee'),
            'total' => $groups->sum('total'),
            'promo' => $promo,
        ];
    }

    public function findPromo(string $code): ?Promo
    {
        $promo = Promo::with('store')->where('code', strtoupper(trim($code)))->first();
        if (! $promo || ! $promo->isUsable()) return null;
        return $promo->isPlatform() || $promo->store?->isActive() ? $promo : null;
    }

    /**
     * Potongan per toko. Voucher toko → hanya toko pemilik. Voucher platform → dihitung dari total
     * belanja lalu dibagi proporsional ke setiap toko (sisa pembulatan ke toko terbesar).
     *
     * @param array<int,int> $subtotals [store_id => subtotal]
     * @return array<int,int> [store_id => potongan]
     */
    public static function allocateDiscount(Promo $promo, array $subtotals): array
    {
        if (! $promo->isPlatform()) {
            $sid = $promo->store_id;
            return isset($subtotals[$sid]) ? [$sid => $promo->discountFor($subtotals[$sid])] : [];
        }
        $total = array_sum($subtotals);
        $discount = $promo->discountFor($total);
        if ($discount <= 0 || $total <= 0) return [];

        $out = [];
        foreach ($subtotals as $sid => $sub) {
            $out[$sid] = (int) floor($discount * $sub / $total);
        }
        arsort($subtotals);
        $out[array_key_first($subtotals)] += $discount - array_sum($out);
        return $out;
    }

    /**
     * @param array{customer_name:string, customer_phone:string, order_type:string, address:?string, note:?string, promo_code:?string} $data
     * @return Collection<int, Order>
     */
    public function place(User $user, array $data, string $paymentMethod): Collection
    {
        $raw = $this->cart->raw();
        if (! $raw) {
            throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
        }

        $orders = DB::transaction(function () use ($user, $data, $paymentMethod, $raw) {
            $products = Product::with('store', 'category')->whereIn('id', array_keys($raw))->lockForUpdate()->get()->keyBy('id');
            $promo = ! empty($data['promo_code']) ? Promo::where('code', strtoupper($data['promo_code']))->lockForUpdate()->first() : null;
            if (! empty($data['promo_code']) && (! $promo || ! $promo->isUsable())) {
                throw ValidationException::withMessages(['promo_code' => 'Kode promo sudah tidak berlaku.']);
            }

            $byStore = [];
            foreach ($raw as $id => $qty) {
                $p = $products->get($id);
                if (! $p || ! $p->isOrderable()) {
                    throw ValidationException::withMessages(['cart' => 'Menu "'.($p->name ?? 'tidak dikenal').'" sudah tidak tersedia. Periksa keranjang kembali.']);
                }
                if ($qty > $p->stock) {
                    throw ValidationException::withMessages(['cart' => 'Stok "'.$p->name.'" tinggal '.$p->stock.' porsi.']);
                }

                $flash = FlashSale::where('product_id', $p->id)->running()->orderByDesc('id')->lockForUpdate()->first();
                $price = $p->price;
                if ($flash) {
                    $limit = min($flash->remaining(), $flash->max_per_order);
                    if ($qty > $limit) {
                        throw ValidationException::withMessages(['cart' => 'Flash sale "'.$p->name.'" maksimal '.$limit.' porsi.']);
                    }
                    $price = $flash->flash_price;
                    $flash->increment('sold', $qty);
                }

                $p->decrement('stock', $qty);
                $p->increment('sold_count', $qty);

                $byStore[$p->store_id][] = [
                    'product_id' => $p->id,
                    'flash_sale_id' => $flash?->id,
                    'product_name' => $p->name,
                    'category_name' => $p->category?->name,
                    'image' => $p->image,
                    'price' => $price,
                    'qty' => $qty,
                    'subtotal' => $price * $qty,
                ];
            }

            $group = (string) Str::uuid();
            $fee = Setting::serviceFee();
            $orders = collect();
            $promoUsed = false;
            $discounts = $promo ? self::allocateDiscount($promo, array_map(fn ($items) => array_sum(array_column($items, 'subtotal')), $byStore)) : [];

            foreach ($byStore as $storeId => $items) {
                $subtotal = array_sum(array_column($items, 'subtotal'));
                $discount = $discounts[$storeId] ?? 0;

                $order = Order::create([
                    'code' => $this->newCode(),
                    'checkout_group' => $group,
                    'user_id' => $user->id,
                    'store_id' => $storeId,
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $data['customer_phone'],
                    'order_type' => $data['order_type'],
                    'address' => $data['order_type'] === 'delivery' ? $data['address'] : null,
                    'note' => $data['note'] ?? null,
                    'payment_method' => $paymentMethod,
                    'payment_status' => 'belum_bayar',
                    'status' => 'menunggu',
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'service_fee' => $fee,
                    'total' => $subtotal - $discount + $fee,
                    'promo_id' => $discount > 0 ? $promo->id : null,
                    'promo_code' => $discount > 0 ? $promo->code : null,
                ]);
                $order->items()->createMany($items);
                if ($discount > 0) $promoUsed = true;
                $orders->push($order);
            }

            if ($promoUsed) $promo->increment('used');

            return $orders;
        });

        $this->cart->clear();

        // catat pembayaran (satu untuk seluruh checkout); gateway dipanggil di dalam PaymentService
        $payment = app(PaymentService::class)->start($orders, $user, $paymentMethod);
        $orders->each->setRelation('payment', $payment);

        foreach ($orders as $order) {
            $order->load('store');
            Activity::log('Buat pesanan', '#'.$order->code, 'Pesanan ke '.$order->store->name.' · '.Order::PAYMENT_METHODS[$paymentMethod], $order, $user);
            UserNotification::send($order->store->user_id, 'Pesanan baru #'.$order->code, $order->customer_name.' memesan senilai Rp'.number_format($order->total, 0, ',', '.').($paymentMethod === 'cod' ? ' (COD)' : ' · menunggu pembayaran'), '/seller/pesanan');
        }

        return $orders;
    }

    /** Kembalikan stok, kuota flash sale & promo saat pesanan dibatalkan. */
    public function restock(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                if ($item->product_id) {
                    Product::whereKey($item->product_id)->increment('stock', $item->qty);
                    Product::whereKey($item->product_id)->where('sold_count', '>=', $item->qty)->decrement('sold_count', $item->qty);
                }
                if ($item->flash_sale_id) {
                    FlashSale::whereKey($item->flash_sale_id)->where('sold', '>=', $item->qty)->decrement('sold', $item->qty);
                }
            }
            if ($order->promo_id) {
                Promo::whereKey($order->promo_id)->where('used', '>', 0)->decrement('used');
            }
        });
    }

    private function newCode(): string
    {
        do {
            $code = 'FO-'.now()->format('ymd').strtoupper(Str::random(5));
        } while (Order::where('code', $code)->exists());
        return $code;
    }
}
