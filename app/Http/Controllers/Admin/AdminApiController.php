<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\PlatformReview;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warning;
use App\Support\Activity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * API JSON untuk public/js/admin-panel.js.
 * Admin hanya menerima data pengawasan: tidak ada HPP, rekening, atau operasional internal Seller.
 */
class AdminApiController extends Controller
{
    private const DANGER = ['Nonaktif', 'Ditangguhkan', 'Disembunyikan', 'Ditolak'];

    public function module(Request $request, string $module): JsonResponse
    {
        return match ($module) {
            'dashboard' => response()->json($this->dashboard()),
            'laporan' => response()->json($this->report((int) $request->query('period', 7))),
            'pengaturan' => response()->json($this->settings($request)),
            'pelanggan' => response()->json(['rows' => $this->customers()]),
            'seller' => response()->json(['rows' => $this->sellers()]),
            'produk' => response()->json(['rows' => $this->products()]),
            'pengaduan' => response()->json(['rows' => $this->complaints()]),
            'ulasan' => response()->json(['rows' => $this->reviews()]),
            'aktivitas' => response()->json(['rows' => $this->activities()]),
            default => abort(404),
        };
    }

    // ===================================================== LISTING

    private function customers(): array
    {
        return User::where('role', 'customer')->withCount('orders')->latest()->limit(1000)->get()
            ->map(fn (User $u) => [
                'id' => 'C'.$u->id,
                'nama' => $u->name,
                'email' => $u->email,
                'telepon' => $u->phone ?: '—',
                'tanggal' => $u->created_at->toDateString(),
                'pesanan' => $u->orders_count,
                'login' => $u->last_login_at?->format('Y-m-d H:i') ?? '—',
                'status' => $u->isActive() ? 'Aktif' : 'Nonaktif',
                'alasanStatus' => $u->status_reason ?: '—',
                'peringatan' => $this->lastWarning($u),
                'actions' => $u->isActive()
                    ? [['Nonaktifkan', 'Nonaktif'], ['Beri peringatan', 'warning']]
                    : [['Aktifkan kembali', 'Aktif']],
            ])->all();
    }

    private function sellers(): array
    {
        return Store::with('user')->withCount('products')->latest()->limit(1000)->get()
            ->map(fn (Store $s) => [
                'id' => 'S'.$s->id,
                'nama' => $s->name,
                'pemilik' => $s->owner_name ?: $s->user?->name,
                'kategori' => $s->main_category ?: '—',
                'email' => $s->user?->email,
                'telepon' => $s->phone ?: '—',
                'alamat' => $s->address ?: '—',
                'tanggal' => $s->created_at->toDateString(),
                'produkCount' => $s->products_count,
                'status' => $s->statusLabel(),
                'alasanStatus' => $s->status_reason ?: '—',
                'profil' => $s->description ?: 'Mitra kuliner Funfull — profil publik toko.',
                'peringatan' => $this->lastWarning($s),
                'actions' => match ($s->status) {
                    'menunggu' => [['Setujui pendaftaran', 'Aktif'], ['Tolak pendaftaran', 'Ditolak']],
                    'aktif' => [['Tangguhkan toko', 'Ditangguhkan'], ['Beri peringatan', 'warning']],
                    'ditangguhkan' => [['Aktifkan kembali', 'Aktif'], ['Beri peringatan', 'warning']],
                    'ditolak' => [['Setujui pendaftaran', 'Aktif']],
                    default => [],
                },
            ])->all();
    }

    private function products(): array
    {
        return Product::with(['store', 'category', 'reports' => fn ($q) => $q->latest()])->latest()->limit(1000)->get()
            ->map(fn (Product $p) => [
                'id' => 'P'.$p->id,
                'nama' => $p->name,
                'toko' => $p->store?->name,
                'kategori' => $p->category?->name ?? '—',
                'harga' => $p->price,
                'status' => $p->moderationLabel(),
                'ketersediaan' => $p->is_available && $p->stock > 0 ? 'Tersedia' : 'Habis',
                'foto' => $p->imageUrl(),
                'laporan' => $p->reports->isEmpty() ? 'Tidak ada laporan' : $p->reports->count().' laporan · terbaru: '.$p->reports->first()->reason,
                'alasanStatus' => $p->moderation_reason ?: '—',
                'peringatan' => $this->lastWarning($p),
                'tautan' => route('menu.show', $p),
                'actions' => $p->moderation_status === 'disembunyikan'
                    ? [['Tayangkan kembali', 'Tayang']]
                    : array_values(array_filter([
                        ['Sembunyikan produk', 'Disembunyikan'],
                        $p->moderation_status === 'dilaporkan' ? ['Abaikan laporan', 'Tayang'] : null,
                        ['Beri peringatan', 'warning'],
                    ])),
            ])->all();
    }

    private function complaints(): array
    {
        return Complaint::with(['user', 'store', 'order'])->latest()->limit(1000)->get()
            ->map(fn (Complaint $c) => [
                'id' => $c->code,
                'judul' => $c->title,
                'asal' => $c->fromSeller() ? 'Seller' : 'Pelanggan',
                'nama' => $c->user?->name,
                'toko' => $c->store?->name,
                'pesanan' => $c->order ? '#'.$c->order->code : '—',
                'bukti' => $c->description,
                'lampiran' => $c->evidenceExists() ? $c->evidenceUrl() : '',
                'refund' => $c->refund_amount,
                'status' => $c->statusLabel(),
                'refundStatus' => $c->refund_amount > 0 ? $c->refundStatusLabel() : '—',
                'tanggapan' => $c->seller_response ?: '—',
                'tanggapanAdmin' => $c->admin_response ?: '—',
                'tanggal' => $c->created_at->toDateString(),
                // keputusan refund khusus Seller; Admin menindaklanjuti pengaduan non-refund & pengaduan dari Seller
                'actions' => $c->refund_amount === 0 && $c->isOpen()
                    ? array_values(array_filter([$c->status === 'baru' ? ['Tandai ditinjau', 'Ditinjau'] : null, ['Tandai selesai', 'Selesai']]))
                    : [],
            ])->all();
    }

    private function reviews(): array
    {
        $product = Review::with(['user', 'store', 'product'])->latest()->limit(700)->get()->map(fn (Review $r) => [
            'id' => 'R'.$r->id,
            'jenis' => 'Ulasan menu',
            'nama' => $r->user?->name,
            'toko' => $r->store?->name,
            'produk' => $r->product?->name ?? '—',
            'rating' => $r->rating,
            'komentar' => $r->comment ?: '—',
            'balasan' => $r->reply ?: '—',
            'alasan' => $r->report_reason ?: 'Tidak ada laporan',
            'status' => $r->statusLabel(),
            'tanggal' => $r->created_at->toDateString(),
            'peringatan' => $this->lastWarning($r),
            'sort' => $r->created_at->timestamp,
            'actions' => $r->status === 'disembunyikan'
                ? [['Tayangkan kembali', 'Tayang']]
                : array_values(array_filter([['Sembunyikan ulasan', 'Disembunyikan'], $r->status === 'dilaporkan' ? ['Abaikan laporan', 'Tayang'] : null, ['Beri peringatan', 'warning']])),
        ]);

        $platform = PlatformReview::with('user')->latest()->limit(300)->get()->map(fn (PlatformReview $r) => [
            'id' => 'U'.$r->id,
            'jenis' => 'Ulasan platform',
            'nama' => $r->user?->name.' ('.$r->user?->roleLabel().')',
            'toko' => 'Funfull',
            'produk' => $r->title ?: '—',
            'rating' => $r->rating,
            'komentar' => $r->comment,
            'balasan' => '—',
            'alasan' => 'Tidak ada laporan',
            'status' => $r->statusLabel(),
            'tanggal' => $r->created_at->toDateString(),
            'peringatan' => $this->lastWarning($r),
            'sort' => $r->created_at->timestamp,
            'actions' => $r->status === 'disembunyikan'
                ? [['Tayangkan kembali', 'Tayang']]
                : [['Sembunyikan ulasan', 'Disembunyikan'], ['Beri peringatan', 'warning']],
        ]);

        return $product->concat($platform)->sortByDesc('sort')->map(function ($r) { unset($r['sort']); return $r; })->values()->all();
    }

    private function activities(): array
    {
        return ActivityLog::latest('created_at')->latest('id')->limit(1000)->get()->map(fn (ActivityLog $a) => [
            'id' => 'L'.$a->id,
            'tanggal' => $a->created_at->format('Y-m-d H:i:s'),
            'aktor' => $a->actor_name ?: 'Sistem',
            'peran' => match ($a->actor_role) { 'admin' => 'Admin', 'seller' => 'Seller', 'customer' => 'Pelanggan', default => 'Tamu' },
            'jenis' => $a->action,
            'target' => $a->target ?: '—',
            'detail' => $a->description ?: '—',
            'ip' => $a->ip_address ?: '—',
            'actions' => [],
        ])->all();
    }

    // ===================================================== ACTIONS

    public function action(Request $request, string $module, string $id): JsonResponse
    {
        $data = $request->validate([
            'action' => 'required|string|max:30',
            'reason' => 'required|string|min:3|max:1000',
        ], ['reason.required' => 'Isi alasan tindakan terlebih dahulu.']);

        $admin = $request->user();
        $action = $data['action'];
        $reason = $data['reason'];

        [$model, $rows, $label] = match ($module) {
            'pelanggan' => [User::where('role', 'customer')->findOrFail($this->num($id, 'C')), 'customers', 'Pelanggan'],
            'seller' => [Store::with('user')->findOrFail($this->num($id, 'S')), 'sellers', 'Seller'],
            'produk' => [Product::with('store')->findOrFail($this->num($id, 'P')), 'products', 'Produk'],
            'pengaduan' => [Complaint::where('code', $id)->firstOrFail(), 'complaints', 'Pengaduan'],
            'ulasan' => str_starts_with($id, 'U')
                ? [PlatformReview::findOrFail($this->num($id, 'U')), 'reviews', 'Ulasan']
                : [Review::with('product')->findOrFail($this->num($id, 'R')), 'reviews', 'Ulasan'],
            default => abort(404),
        };

        // validasi bahwa aksi memang tersedia untuk baris ini (sama dengan yang ditampilkan di UI)
        $row = collect($this->{$rows}())->firstWhere('id', $id);
        abort_unless($row && collect($row['actions'])->contains(fn ($a) => $a[1] === $action), 422, 'Tindakan tidak tersedia untuk data ini.');

        DB::transaction(function () use ($module, $model, $action, $reason, $admin) {
            if ($action === 'warning') {
                $this->warn($model, $reason, $admin);
                return;
            }
            match ($module) {
                'pelanggan' => $model->forceFill(['status' => $action === 'Nonaktif' ? 'nonaktif' : 'aktif', 'status_reason' => $reason])->save(),
                'seller' => $this->sellerStatus($model, $action, $reason),
                'produk' => $this->productStatus($model, $action, $reason),
                'pengaduan' => $this->complaintStatus($model, $action, $reason),
                'ulasan' => $this->reviewStatus($model, $action, $reason),
            };
        });

        $target = $model instanceof User ? $model->email : ($model->name ?? $model->code ?? $id);
        Activity::log($label.': '.($action === 'warning' ? 'Peringatan' : $action), $id.' · '.$target, $reason, $model, $admin);

        return response()->json(['message' => 'Tindakan berhasil disimpan.']);
    }

    private function sellerStatus(Store $store, string $action, string $reason): void
    {
        $status = ['Aktif' => 'aktif', 'Ditolak' => 'ditolak', 'Ditangguhkan' => 'ditangguhkan'][$action];
        $wasPending = in_array($store->status, ['menunggu', 'ditolak'], true);
        $store->forceFill(['status' => $status, 'status_reason' => $reason]);
        if ($status === 'aktif' && ! $store->verified_at) $store->verified_at = now();
        $store->save();
        if ($status === 'aktif') $store->ensureDefaultCategories();

        $title = match (true) {
            $status === 'aktif' && $wasPending => 'Pendaftaran toko disetujui 🎉',
            $status === 'aktif' => 'Toko diaktifkan kembali',
            $status === 'ditolak' => 'Pendaftaran toko ditolak',
            default => 'Toko ditangguhkan',
        };
        UserNotification::send($store->user_id, $title, $reason, '/seller');
    }

    private function complaintStatus(Complaint $complaint, string $action, string $reason): void
    {
        $complaint->forceFill(['status' => strtolower($action), 'admin_response' => $reason])->save();
        UserNotification::send($complaint->user_id, 'Pengaduan '.$complaint->code.' '.strtolower($action === 'Ditinjau' ? 'sedang ditinjau' : 'selesai'), $reason,
            $complaint->fromSeller() ? '/seller/refund' : ($complaint->order ? route('orders.track', $complaint->order) : null));
    }

    private function productStatus(Product $product, string $action, string $reason): void
    {
        $product->forceFill(['moderation_status' => strtolower($action), 'moderation_reason' => $reason])->save();
        if ($action === 'Tayang') $product->reports()->delete();
        UserNotification::send($product->store->user_id, 'Menu '.$product->name.' '.($action === 'Disembunyikan' ? 'disembunyikan Admin' : 'ditayangkan kembali'), $reason, '/seller/menu');
    }

    private function reviewStatus(Model $review, string $action, string $reason): void
    {
        $review->forceFill(['status' => strtolower($action)]);
        if ($review instanceof Review && $action === 'Tayang') $review->report_reason = null;
        $review->save();
        if ($review instanceof Review && $action === 'Disembunyikan') {
            UserNotification::send($review->user_id, 'Ulasanmu disembunyikan Admin', $reason);
        }
    }

    private function warn(Model $model, string $reason, User $admin): void
    {
        $recipient = match (true) {
            $model instanceof User => $model->id,
            $model instanceof Store => $model->user_id,
            $model instanceof Product => $model->store->user_id,
            default => $model->user_id ?? null,
        };
        $w = new Warning(['recipient_id' => $recipient, 'admin_id' => $admin->id, 'reason' => $reason]);
        $w->subject()->associate($model);
        $w->save();
        UserNotification::send($recipient, 'Peringatan dari Admin Funfull', $reason, $model instanceof User ? '/profil' : '/seller');
    }

    private function lastWarning(Model $model): string
    {
        $w = Warning::where('subject_type', $model->getMorphClass())->where('subject_id', $model->getKey())->latest()->first();
        return $w ? $w->reason.' ('.$w->created_at->format('d/m/Y').')' : '—';
    }

    private function num(string $id, string $prefix): int
    {
        abort_unless(str_starts_with($id, $prefix) && ctype_digit(substr($id, 1)), 404);
        return (int) substr($id, 1);
    }

    // ===================================================== DASHBOARD & LAPORAN

    private function dashboard(): array
    {
        $customers = User::where('role', 'customer')->get(['created_at']);
        $stores = Store::get(['name', 'status', 'created_at']);
        $orders = Order::where('created_at', '>=', today()->subDays(6))->get(['created_at']);

        return [
            'stats' => [
                'pelanggan' => $customers->count(),
                'seller' => $stores->count(),
                'sellerAktif' => $stores->where('status', 'aktif')->count(),
                'produk' => Product::where('moderation_status', '!=', 'disembunyikan')->whereHas('store', fn ($q) => $q->where('status', 'aktif'))->count(),
                'transaksi' => Order::count(),
            ],
            'growth' => $this->series($customers->concat($stores), 7),
            'transactions' => $this->series($orders, 7),
            'links' => [
                ['Seller menunggu verifikasi', $stores->where('status', 'menunggu')->count(), '/admin/pengguna/seller'],
                ['Produk dilaporkan', Product::where('moderation_status', 'dilaporkan')->count(), '/admin/menu'],
                ['Pengaduan terbuka', Complaint::whereIn('status', ['baru', 'ditinjau'])->count(), '/admin/pengaduan'],
                ['Ulasan dilaporkan', Review::where('status', 'dilaporkan')->count(), '/admin/ulasan'],
            ],
            'recent' => ActivityLog::latest('created_at')->latest('id')->limit(6)->get()
                ->map(fn ($a) => [$a->action.' · '.($a->target ?: $a->actor_name), $a->created_at->format('d/m/Y H.i')])->all(),
            'platformRating' => round((float) PlatformReview::where('status', 'tayang')->avg('rating'), 1),
        ];
    }

    private function report(int $period): array
    {
        $period = in_array($period, [7, 14, 30], true) ? $period : 7;
        $from = today()->subDays($period - 1);

        $customers = User::where('role', 'customer')->where('created_at', '>=', $from)->get(['created_at']);
        $stores = Store::where('created_at', '>=', $from)->get(['created_at']);
        $tx = Order::with('store:id,name')->where('created_at', '>=', $from)->where('status', '!=', 'dibatalkan')->get(['id', 'store_id', 'total', 'created_at']);

        $categories = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.created_at', '>=', $from)->where('orders.status', '!=', 'dibatalkan')
            ->selectRaw("COALESCE(order_items.category_name, 'Lainnya') nama, COUNT(DISTINCT orders.id) c")
            ->groupBy('nama')->orderByDesc('c')->limit(5)->get()->map(fn ($r) => [$r->nama, $r->c])->all();

        $topStores = $tx->groupBy(fn ($o) => $o->store?->name ?? '—')->map->count()->sortDesc()->take(5)
            ->map(fn ($c, $n) => [$n, $c])->values()->all();

        return [
            'period' => $period,
            'stats' => [
                'pelanggan' => $customers->count(), 'seller' => $stores->count(),
                'transaksi' => $tx->count(), 'nilai' => (int) $tx->sum('total'),
            ],
            'customers' => $this->series($customers, $period),
            'sellers' => $this->series($stores, $period),
            'transactions' => $this->series($tx, $period),
            'categories' => $categories,
            'stores' => $topStores,
        ];
    }

    public function export(Request $request): StreamedResponse
    {
        $period = in_array((int) $request->query('period'), [7, 14, 30], true) ? (int) $request->query('period') : 7;
        $from = today()->subDays($period - 1);
        Activity::log('Ekspor laporan', 'Laporan platform', 'CSV '.$period.' hari');

        return response()->streamDownload(function () use ($from) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Jenis', 'ID', 'Tanggal', 'Nama/Toko', 'Kategori', 'Nominal', 'Status']);
            User::where('role', 'customer')->where('created_at', '>=', $from)->orderBy('created_at')->each(fn ($u) => fputcsv($out, $this->csv(['Pelanggan', 'C'.$u->id, $u->created_at->toDateString(), $u->name, '', '', $u->status])));
            Store::where('created_at', '>=', $from)->orderBy('created_at')->each(fn ($s) => fputcsv($out, $this->csv(['Seller', 'S'.$s->id, $s->created_at->toDateString(), $s->name, $s->main_category, '', $s->statusLabel()])));
            Order::with('store')->where('created_at', '>=', $from)->orderBy('created_at')->each(fn ($o) => fputcsv($out, $this->csv(['Transaksi', $o->code, $o->created_at->toDateString(), $o->store?->name, '', $o->total, $o->statusLabel()])));
            fclose($out);
        }, 'funfull-laporan-'.$period.'hari.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function csv(array $row): array
    {
        return array_map(fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : (string) $v, $row);
    }

    private function series($rows, int $days): array
    {
        $byDay = collect($rows)->groupBy(fn ($r) => Carbon::parse($r->created_at)->toDateString());
        return collect(range($days - 1, 0))->map(function ($n) use ($byDay) {
            $d = today()->subDays($n);
            return ['label' => $d->format('d/m'), 'value' => $byDay->get($d->toDateString(), collect())->count()];
        })->all();
    }

    // ===================================================== PENGATURAN

    private function settings(Request $request): array
    {
        $s = Setting::allValues();
        return [
            'nama' => $s['nama'], 'email' => $s['email'], 'telepon' => $s['telepon'], 'deskripsi' => $s['deskripsi'],
            'syarat' => $s['syarat'], 'privasi' => $s['privasi'], 'biaya_layanan' => (int) $s['biaya_layanan'],
            'batas_bayar_menit' => \App\Services\PaymentService::expireMinutes(),
            'instagram' => $s['instagram'] ?? '', 'facebook' => $s['facebook'] ?? '', 'tiktok' => $s['tiktok'] ?? '',
            'logo' => $s['logo'] ? Storage::disk('public')->url($s['logo']) : '',
            'profil' => $request->user()->name,
            'emailAdmin' => $s['email_admin'] ?? '',
        ];
    }

    public function saveSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => 'required|string|max:80',
            'deskripsi' => 'nullable|string|max:500',
            'email' => 'required|email|max:191',
            'telepon' => 'nullable|string|max:32',
            'syarat' => 'nullable|string|max:20000',
            'privasi' => 'nullable|string|max:20000',
            'biaya_layanan' => 'required|integer|min:0|max:100000',
            'batas_bayar_menit' => 'required|integer|min:0|max:10080',
            'instagram' => 'nullable|url|max:255',
            'facebook' => 'nullable|url|max:255',
            'tiktok' => 'nullable|url|max:255',
            'profil' => 'required|string|max:255',
            'emailAdmin' => 'nullable|email|max:191',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:500',
        ]);

        $values = collect($data)->only(['nama', 'deskripsi', 'email', 'telepon', 'syarat', 'privasi', 'biaya_layanan', 'batas_bayar_menit', 'instagram', 'facebook', 'tiktok'])
            ->map(fn ($v) => (string) ($v ?? ''))->all();
        $values['email_admin'] = (string) ($data['emailAdmin'] ?? '');

        if ($request->hasFile('logo')) {
            $old = Setting::get('logo');
            if ($old) Storage::disk('public')->delete($old);
            $values['logo'] = $request->file('logo')->store('settings', 'public');
        }
        Setting::put($values);

        $request->user()->forceFill(['name' => $data['profil']])->save();
        Activity::log('Pengaturan', 'Platform', 'Perubahan pengaturan sistem');

        return response()->json(['message' => 'Pengaturan berhasil disimpan.'] + $this->settings($request));
    }
}
