<?php

namespace App\Http\Controllers\Seller;

use App\Models\FlashSale;
use App\Models\Order;
use App\Models\Promo;
use App\Support\Activity;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Promo (kode voucher toko) dan Flash Sale. */
class PromoController extends SellerController
{
    public function index(Request $request)
    {
        $store = $this->shop($request);
        $promos = $store->promos()->latest()->get();
        $flashSales = $store->flashSales()->with('product')->latest('starts_at')->get();

        $promoOrders = Order::where('store_id', $store->id)->where('status', '!=', 'dibatalkan')
            ->where(fn ($q) => $q->whereNotNull('promo_id')->orWhereHas('items', fn ($i) => $i->whereNotNull('flash_sale_id')));
        $allRevenue = Order::where('store_id', $store->id)->where('status', '!=', 'dibatalkan')->sum('total');
        $promoRevenue = (clone $promoOrders)->sum('total');

        $active = $promos->filter->isUsable()->count() + $flashSales->filter->isRunning()->count();
        $nearestEnd = $promos->filter->isUsable()->min('ends_at');

        return view('pages.seller.promo', [
            'promos' => $promos,
            'flashSales' => $flashSales,
            'products' => $store->products()->orderBy('name')->get(['id', 'name', 'price', 'stock']),
            'stats' => [
                'active' => $active,
                'activeNote' => $nearestEnd ? 'Berjalan hingga '.$nearestEnd->translatedFormat('d M') : 'Belum ada promo berjalan',
                'claims' => $promos->sum('used') + $flashSales->sum('sold'),
                'revenue' => Rupiah::format($promoRevenue),
                'share' => $allRevenue > 0 ? 'Kontribusi '.round($promoRevenue / $allRevenue * 100).'% omzet' : 'Belum ada omzet',
            ],
        ]);
    }

    public function store(Request $request)
    {
        $promo = new Promo($this->validated($request));
        $promo->store_id = $this->shop($request)->id;
        $promo->save();
        Activity::log('Buat promo', $promo->code, $promo->title, $promo);
        return back()->with('status', 'Promo '.$promo->code.' dibuat.');
    }

    public function update(Request $request, Promo $promo)
    {
        $this->own($request, $promo);
        $promo->fill($this->validated($request, $promo))->save();
        Activity::log('Ubah promo', $promo->code, $promo->title, $promo);
        return back()->with('status', 'Promo '.$promo->code.' diperbarui.');
    }

    public function toggle(Request $request, Promo $promo)
    {
        $this->own($request, $promo);
        $promo->is_active = $request->boolean('aktif');
        $promo->save();
        Activity::log('Status promo', $promo->code, $promo->is_active ? 'Aktif' : 'Nonaktif', $promo);
        return $this->done($request, 'Status promo '.$promo->code.' diubah', ['aktif' => $promo->is_active]);
    }

    public function destroy(Request $request, Promo $promo)
    {
        $this->own($request, $promo);
        $code = $promo->code;
        $promo->delete();
        Activity::log('Hapus promo', $code);
        return back()->with('status', 'Promo '.$code.' dihapus.');
    }

    // ---------------- FLASH SALE ----------------

    public function storeFlash(Request $request)
    {
        $data = $this->validatedFlash($request);
        $fs = new FlashSale($data);
        $fs->store_id = $this->shop($request)->id;
        $fs->save();
        Activity::log('Buat flash sale', $fs->product->name, Rupiah::format($fs->flash_price).' · kuota '.$fs->quota, $fs);
        return back()->with('status', 'Flash sale '.$fs->product->name.' dijadwalkan.');
    }

    public function updateFlash(Request $request, FlashSale $flashSale)
    {
        $this->own($request, $flashSale);
        $data = $this->validatedFlash($request, $flashSale);
        if ($data['quota'] < $flashSale->sold) {
            return back()->withErrors(['quota' => 'Kuota tidak boleh lebih kecil dari jumlah terjual ('.$flashSale->sold.').']);
        }
        $flashSale->fill($data)->save();
        Activity::log('Ubah flash sale', $flashSale->product->name, null, $flashSale);
        return back()->with('status', 'Flash sale diperbarui.');
    }

    public function toggleFlash(Request $request, FlashSale $flashSale)
    {
        $this->own($request, $flashSale);
        $flashSale->is_active = $request->boolean('aktif');
        $flashSale->save();
        Activity::log('Status flash sale', $flashSale->product->name, $flashSale->is_active ? 'Aktif' : 'Nonaktif', $flashSale);
        return $this->done($request, 'Status flash sale diubah', ['aktif' => $flashSale->is_active]);
    }

    public function destroyFlash(Request $request, FlashSale $flashSale)
    {
        $this->own($request, $flashSale);
        $name = $flashSale->product?->name;
        $flashSale->delete();
        Activity::log('Hapus flash sale', $name);
        return back()->with('status', 'Flash sale dihapus.');
    }

    private function validated(Request $request, ?Promo $ignore = null): array
    {
        $request->merge(['code' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('code')))]);
        $data = $request->validate([
            'title' => 'required|string|max:120',
            'code' => ['required', 'alpha_num', 'max:40', Rule::unique('promos', 'code')->ignore($ignore?->id)],
            'label' => ['required', Rule::in(['Menu Murah', 'Paket Hemat', 'Voucher Toko'])],
            'type' => ['required', Rule::in(['persen', 'nominal'])],
            'value' => 'required|integer|min:1|max:10000000',
            'min_order' => 'nullable|integer|min:0',
            'max_discount' => 'nullable|integer|min:0',
            'quota' => 'required|integer|min:0|max:100000',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after_or_equal:starts_at',
        ], ['code.unique' => 'Kode promo sudah dipakai.', 'code.alpha_num' => 'Kode promo hanya huruf dan angka.']);

        if ($data['type'] === 'persen' && $data['value'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['value' => 'Diskon persen maksimal 100%.']);
        }
        $data['min_order'] = (int) ($data['min_order'] ?? 0);
        $data['max_discount'] = ($data['max_discount'] ?? null) ?: null;
        $data['is_active'] = $ignore ? $ignore->is_active : true;
        return $data;
    }

    private function validatedFlash(Request $request, ?FlashSale $current = null): array
    {
        $storeId = $this->shop($request)->id;
        $data = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->where('store_id', $storeId)],
            'flash_price' => 'required|integer|min:100',
            'quota' => 'required|integer|min:1|max:10000',
            'max_per_order' => 'required|integer|min:1|max:50',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
        ], ['ends_at.after' => 'Waktu selesai harus setelah waktu mulai.']);

        $product = \App\Models\Product::find($data['product_id']);
        if ($data['flash_price'] >= $product->price) {
            throw \Illuminate\Validation\ValidationException::withMessages(['flash_price' => 'Harga flash sale harus lebih murah dari harga normal ('.Rupiah::format($product->price).').']);
        }

        $starts = Carbon::parse($data['starts_at']);
        $ends = Carbon::parse($data['ends_at']);
        $overlap = FlashSale::where('product_id', $product->id)->where('is_active', true)
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->where('starts_at', '<', $ends)->where('ends_at', '>', $starts)->exists();
        if ($overlap) {
            throw \Illuminate\Validation\ValidationException::withMessages(['starts_at' => 'Menu ini sudah punya flash sale aktif pada rentang waktu tersebut.']);
        }

        $data['starts_at'] = $starts;
        $data['ends_at'] = $ends;
        $data['is_active'] = $current ? $current->is_active : true;
        return $data;
    }
}
