<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogCategory;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Store;
use App\Models\User;
use App\Support\Activity;
use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Halaman Admin berbasis Blade: Transaksi, Master Kategori, Promo Platform, Kelola Admin, Ringkasan. */
class AdminPageController extends Controller
{
    public const ADMIN_ROLES = ['Super Admin', 'Admin Operasional', 'Admin Keuangan', 'Moderator Konten'];

    // =============================================================== TRANSAKSI (pemantauan, tanpa aksi pemrosesan)
    public function orders(Request $request)
    {
        $tab = in_array($request->query('tab'), ['aktif', 'riwayat'], true) ? $request->query('tab') : 'semua';
        $orders = Order::with(['store:id,name', 'items', 'payment', 'complaints'])->latest()->limit(500)->get();

        return view('pages.admin.pesanan', [
            'presetTab' => $tab,
            'orders' => $orders,
            'counts' => [
                'semua' => $orders->count(),
                'aktif' => $orders->whereIn('status', ['menunggu', 'diproses', 'siap'])->count(),
                'riwayat' => $orders->whereIn('status', ['selesai', 'dibatalkan'])->count(),
            ],
        ]);
    }

    // =============================================================== MASTER KATEGORI
    public function categories()
    {
        $usage = Category::query()
            ->whereHas('store', fn ($q) => $q->where('status', 'aktif'))
            ->withCount('products')->get()->groupBy('slug');

        $masters = CatalogCategory::orderBy('sort')->orderBy('name')->get()->map(function (CatalogCategory $c) use ($usage) {
            $rows = $usage->get($c->slug, collect());
            $c->menu_count = $rows->sum('products_count');
            $c->store_count = $rows->pluck('store_id')->unique()->count();
            return $c;
        });

        // kategori buatan seller yang belum punya master (untuk dipromosikan Admin)
        $unmapped = $usage->keys()->diff($masters->pluck('slug'))->map(fn ($slug) => [
            'slug' => $slug, 'name' => $usage[$slug]->first()->name,
            'menu' => $usage[$slug]->sum('products_count'), 'toko' => $usage[$slug]->pluck('store_id')->unique()->count(),
        ])->values();

        return view('pages.admin.kategori', compact('masters', 'unmapped'));
    }

    public function storeCategory(Request $request)
    {
        $data = $this->categoryData($request);
        $cat = CatalogCategory::create($data);
        Activity::log('Tambah master kategori', $cat->name, '/'.$cat->slug, $cat);
        return back()->with('status', 'Master kategori '.$cat->name.' disimpan.');
    }

    public function updateCategory(Request $request, CatalogCategory $category)
    {
        $category->fill($this->categoryData($request, $category))->save();
        Activity::log('Ubah master kategori', $category->name, null, $category);
        return back()->with('status', 'Master kategori '.$category->name.' diperbarui.');
    }

    public function toggleCategory(Request $request, CatalogCategory $category)
    {
        $category->is_active = ! $category->is_active;
        $category->save();
        Activity::log($category->is_active ? 'Aktifkan kategori' : 'Nonaktifkan kategori', $category->name, 'Menu dengan kategori ini '.($category->is_active ? 'tampil' : 'disembunyikan').' di katalog', $category);
        return back()->with('status', 'Kategori '.$category->name.' '.($category->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroyCategory(CatalogCategory $category)
    {
        $name = $category->name;
        $category->delete(); // kategori toko tetap ada; hanya tampilan master yang dihapus
        Activity::log('Hapus master kategori', $name);
        return back()->with('status', 'Master kategori '.$name.' dihapus.');
    }

    private function categoryData(Request $request, ?CatalogCategory $ignore = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);
        return $request->validate([
            'name' => 'required|string|max:80',
            'slug' => ['required', 'string', 'max:100', Rule::unique('catalog_categories', 'slug')->ignore($ignore?->id)],
            'tagline' => 'nullable|string|max:255',
            'icon' => ['required', Rule::in(array_keys(CatalogCategory::ICONS))],
            'tone' => ['required', Rule::in(CatalogCategory::TONES)],
            'sort' => 'nullable|integer|min:0|max:999',
        ], ['slug.unique' => 'Slug kategori sudah dipakai.']) + ['sort' => 0];
    }

    // =============================================================== PROMO PLATFORM (voucher lintas toko)
    public function promos()
    {
        $promos = Promo::whereNull('store_id')->latest()->get();
        $subsidy = Order::whereIn('promo_id', $promos->pluck('id'))->where('status', '!=', 'dibatalkan')->sum('discount');
        return view('pages.admin.promo', ['campaigns' => $promos, 'subsidy' => Rupiah::format($subsidy)]);
    }

    public function storePromo(Request $request)
    {
        $promo = new Promo($this->promoData($request));
        $promo->store_id = null;
        $promo->is_active = true;
        $promo->save();
        Activity::log('Buat promo platform', $promo->code, $promo->title, $promo);
        return back()->with('status', 'Kampanye '.$promo->code.' dibuat.');
    }

    public function updatePromo(Request $request, Promo $promo)
    {
        abort_unless($promo->isPlatform(), 404);
        $promo->fill($this->promoData($request, $promo))->save();
        Activity::log('Ubah promo platform', $promo->code, $promo->title, $promo);
        return back()->with('status', 'Kampanye '.$promo->code.' diperbarui.');
    }

    public function togglePromo(Request $request, Promo $promo)
    {
        abort_unless($promo->isPlatform(), 404);
        $promo->is_active = $request->boolean('aktif');
        $promo->save();
        Activity::log('Status promo platform', $promo->code, $promo->is_active ? 'Aktif' : 'Nonaktif', $promo);
        return $request->expectsJson()
            ? response()->json(['message' => 'Kampanye '.$promo->code.' '.($promo->is_active ? 'diaktifkan' : 'dinonaktifkan'), 'aktif' => $promo->is_active])
            : back();
    }

    public function endPromo(Promo $promo)
    {
        abort_unless($promo->isPlatform(), 404);
        $promo->forceFill(['is_active' => false, 'ends_at' => today()->subDay()->max($promo->starts_at)])->save();
        Activity::log('Akhiri promo platform', $promo->code, null, $promo);
        return back()->with('status', 'Kampanye '.$promo->code.' diakhiri.');
    }

    private function promoData(Request $request, ?Promo $ignore = null): array
    {
        $request->merge(['code' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('code')))]);
        $data = $request->validate([
            'title' => 'required|string|max:120',
            'code' => ['required', 'alpha_num', 'max:40', Rule::unique('promos', 'code')->ignore($ignore?->id)],
            'label' => ['required', Rule::in(['Voucher Toko', 'Menu Murah', 'Paket Hemat'])],
            'type' => ['required', Rule::in(['persen', 'nominal'])],
            'value' => 'required|integer|min:1|max:10000000',
            'min_order' => 'nullable|integer|min:0',
            'max_discount' => 'nullable|integer|min:0',
            'quota' => 'required|integer|min:0|max:1000000',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after_or_equal:starts_at',
        ], ['code.unique' => 'Kode promo sudah dipakai.']);
        if ($data['type'] === 'persen' && $data['value'] > 100) {
            throw ValidationException::withMessages(['value' => 'Diskon persen maksimal 100%.']);
        }
        $data['min_order'] = (int) ($data['min_order'] ?? 0);
        $data['max_discount'] = ($data['max_discount'] ?? null) ?: null;
        return $data;
    }

    // =============================================================== KELOLA ADMIN
    public function admins()
    {
        return view('pages.admin.pengguna.admin', [
            'admins' => User::where('role', 'admin')->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")->orderBy('name')->get(),
            'roles' => self::ADMIN_ROLES,
            'canManage' => auth()->user()->isSuperAdmin(),
        ]);
    }

    public function storeAdmin(Request $request)
    {
        $this->superOnly($request);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:191|unique:users,email',
            'admin_role' => ['required', Rule::in(self::ADMIN_ROLES)],
            'password' => 'required|string|min:8|confirmed',
        ], ['email.unique' => 'Email sudah terdaftar.']);

        $u = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $u->role = 'admin';
        $u->admin_role = $data['admin_role'];
        $u->status = 'aktif';
        $u->save();
        Activity::log('Tambah admin', $u->email, $u->admin_role, $u);
        return back()->with('status', 'Admin '.$u->name.' ditambahkan.');
    }

    public function updateAdmin(Request $request, User $admin)
    {
        $this->superOnly($request);
        abort_unless($admin->isAdmin(), 404);
        $data = $request->validate(['admin_role' => ['required', Rule::in(self::ADMIN_ROLES)]]);
        if ($admin->admin_role === 'Super Admin' && $data['admin_role'] !== 'Super Admin') {
            $this->ensureAnotherSuper($admin);
        }
        $admin->forceFill(['admin_role' => $data['admin_role']])->save();
        Activity::log('Ubah peran admin', $admin->email, $data['admin_role'], $admin);
        return back()->with('status', 'Peran '.$admin->name.' menjadi '.$data['admin_role'].'.');
    }

    public function toggleAdmin(Request $request, User $admin)
    {
        $this->superOnly($request);
        abort_unless($admin->isAdmin(), 404);
        if ($admin->id === $request->user()->id) {
            return back()->withErrors(['admin' => 'Tidak dapat menonaktifkan akun sendiri.']);
        }
        if ($admin->isActive() && $admin->isSuperAdmin()) {
            $this->ensureAnotherSuper($admin);
        }
        $admin->forceFill(['status' => $admin->isActive() ? 'nonaktif' : 'aktif', 'status_reason' => $admin->isActive() ? 'Dinonaktifkan Super Admin' : null])->save();
        Activity::log($admin->isActive() ? 'Aktifkan admin' : 'Nonaktifkan admin', $admin->email, null, $admin);
        return back()->with('status', 'Akses '.$admin->name.' '.($admin->isActive() ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    private function superOnly(Request $request): void
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengelola akun admin.');
    }

    private function ensureAnotherSuper(User $except): void
    {
        $others = User::where('role', 'admin')->where('status', 'aktif')->whereKeyNot($except->id)
            ->where(fn ($q) => $q->whereNull('admin_role')->orWhere('admin_role', 'Super Admin'))->exists();
        if (! $others) {
            throw ValidationException::withMessages(['admin' => 'Minimal harus ada satu Super Admin aktif.']);
        }
    }

    // =============================================================== RINGKASAN PLATFORM
    public function summary()
    {
        $month = Order::where('created_at', '>=', today()->startOfMonth())->where('status', '!=', 'dibatalkan');
        $lastMonth = Order::whereBetween('created_at', [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()])->where('status', '!=', 'dibatalkan');
        $monthCount = (clone $month)->count();
        $lastCount = (clone $lastMonth)->count();
        $newUsers = User::where('created_at', '>=', today()->subDays(6))->count();

        $days = collect(range(6, 0))->map(fn ($n) => today()->subDays($n));
        $daily = Order::where('created_at', '>=', today()->subDays(6))->where('status', '!=', 'dibatalkan')->get(['created_at', 'total'])
            ->groupBy(fn ($o) => $o->created_at->toDateString());
        $names = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        $topSellers = Order::where('created_at', '>=', today()->startOfMonth())->where('status', '!=', 'dibatalkan')
            ->selectRaw('store_id, COUNT(*) c, SUM(total) omzet')->groupBy('store_id')->orderByDesc('omzet')->limit(5)->get()
            ->map(function ($r) { $r->store = Store::find($r->store_id); return $r; });

        return view('pages.admin.ringkasan', [
            'stats' => [
                'users' => User::where('role', '!=', 'admin')->count(),
                'newUsers' => $newUsers,
                'stores' => Store::count(),
                'pending' => Store::where('status', 'menunggu')->count(),
                'monthOrders' => $monthCount,
                'orderTrend' => $lastCount ? (($monthCount >= $lastCount ? '+' : '').number_format(($monthCount - $lastCount) / $lastCount * 100, 1, ',', '.').'% vs bulan lalu') : 'Belum ada pembanding',
                'gmv' => Rupiah::format((clone $month)->sum('total')),
                'products' => Product::published()->count(),
            ],
            'chart' => [
                'labels' => $days->map(fn ($d) => $names[$d->dayOfWeek])->all(),
                'values' => $days->map(fn ($d) => round($daily->get($d->toDateString(), collect())->sum('total') / 1000))->all(),
                'details' => $days->map(fn ($d) => Rupiah::format($daily->get($d->toDateString(), collect())->sum('total')).' · '.$daily->get($d->toDateString(), collect())->count().' pesanan')->all(),
            ],
            'pendingStores' => Store::with('user')->where('status', 'menunggu')->latest()->limit(5)->get(),
            'topSellers' => $topSellers,
            'latestOrders' => Order::with('store:id,name')->latest()->limit(6)->get(),
        ]);
    }
}
