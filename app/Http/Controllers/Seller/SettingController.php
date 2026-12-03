<?php

namespace App\Http\Controllers\Seller;

use App\Models\Store;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SettingController extends SellerController
{
    public const BANKS = ['Bank BCA', 'Bank Mandiri', 'Bank BRI', 'Bank BNI', 'GoPay / OVO', 'DANA'];

    public function index(Request $request)
    {
        return view('pages.seller.pengaturan', ['store' => $this->shop($request), 'banks' => self::BANKS]);
    }

    public function profile(Request $request)
    {
        $store = $this->shop($request);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'owner_name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'hours' => 'nullable|string|max:60',
            'address' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'logo_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:1024',
        ]);
        unset($data['logo_file']);

        $store->fill($data);
        if ($store->isDirty('name')) {
            $store->slug = Store::uniqueSlug($store->name, $store->id);
        }
        if ($request->hasFile('logo_file')) {
            if ($store->logo && ! Str::startsWith($store->logo, 'http')) Storage::disk('public')->delete($store->logo);
            $store->logo = $request->file('logo_file')->store('stores', 'public');
        }
        $store->save();

        Activity::log('Ubah profil toko', $store->name, null, $store);
        return back()->with('status', 'Profil toko berhasil diperbarui!');
    }

    public function bank(Request $request)
    {
        $store = $this->shop($request);
        $data = $request->validate([
            'bank_name' => ['required', Rule::in(self::BANKS)],
            'bank_account' => ['required', 'string', 'max:40', 'regex:/^[0-9\s\-]{6,40}$/'],
            'bank_holder' => 'required|string|max:120',
        ], ['bank_account.regex' => 'Nomor rekening hanya berisi angka.']);
        $store->fill($data)->save();

        Activity::log('Ubah rekening', $store->name, $data['bank_name'], $store);
        return back()->with('status', 'Rekening pencairan disimpan!');
    }

    public function toggleOpen(Request $request)
    {
        $store = $this->shop($request);
        $store->is_open = $request->boolean('aktif');
        $store->save();
        Activity::log($store->is_open ? 'Buka toko' : 'Tutup toko', $store->name, null, $store);
        return $this->done($request, $store->is_open ? 'Toko sekarang BUKA' : 'Toko ditutup sementara', ['aktif' => $store->is_open]);
    }

    public function prefs(Request $request)
    {
        $store = $this->shop($request);
        $data = $request->validate(['key' => ['required', Rule::in(['sound', 'auto_accept', 'daily_email'])], 'aktif' => 'required|boolean']);
        $prefs = $store->notification_prefs ?? [];
        $prefs[$data['key']] = (bool) $data['aktif'];
        $store->notification_prefs = $prefs;
        $store->save();
        return $this->done($request, 'Preferensi notifikasi disimpan');
    }
}
