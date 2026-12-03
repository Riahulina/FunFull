<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Pendaftaran Seller publik. Akun dibuat dengan role seller + toko berstatus "menunggu".
 * Panel Seller baru terbuka setelah Admin menyetujui (Manajemen Seller).
 */
class SellerRegistrationController extends Controller
{
    public const CATEGORIES = ['Makanan Utama', 'Camilan', 'Minuman', 'Aneka Kuliner'];

    public function create()
    {
        return view('pages.daftar-seller', ['categories' => self::CATEGORIES]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:191|unique:users,email',
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => 'required|string|min:8|confirmed',
            'store_name' => 'required|string|max:120',
            'main_category' => 'required|in:' . implode(',', self::CATEGORIES),
            'address' => 'required|string|max:255',
            'hours' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:1000',
            'terms' => 'accepted',
        ], [
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain untuk akun Seller.',
            'phone.regex' => 'Nomor telepon tidak valid.',
            'terms.accepted' => 'Setujui syarat dan ketentuan Seller terlebih dahulu.',
        ]);

        [$user, $store] = DB::transaction(function () use ($data) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'password' => $data['password']]);
            $user->role = 'seller';
            $user->status = 'aktif';
            $user->save();

            $store = new Store([
                'name' => $data['store_name'],
                'owner_name' => $data['name'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'hours' => $data['hours'] ?? null,
                'main_category' => $data['main_category'],
                'description' => $data['description'] ?? null,
                'is_open' => true,
                'notification_prefs' => ['sound' => true, 'auto_accept' => false, 'daily_email' => true],
            ]);
            $store->user_id = $user->id;
            $store->status = 'menunggu';
            $store->save();

            return [$user, $store];
        });

        Auth::login($user);
        $request->session()->regenerate();
        Activity::log('Pendaftaran seller', $store->name, 'Toko menunggu verifikasi Admin', $store, $user);

        User::where('role', 'admin')->where('status', 'aktif')->pluck('id')->each(
            fn($id) => UserNotification::send($id, 'Pendaftaran Seller baru', $store->name . ' menunggu verifikasi.', '/admin/pengguna/seller')
        );

        return redirect()->route('seller.status');
    }

    /** Halaman status untuk seller yang tokonya belum aktif. */
    public function status(Request $request)
    {
        $store = $request->user()->store;
        if ($store?->isActive()) {
            return redirect('/seller/dashboard');
        }
        return view('pages.seller-status', ['store' => $store]);
    }
}
