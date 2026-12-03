<?php

namespace App\Http\Controllers;

use App\Models\CatalogCategory;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\Product;
use App\Models\ProductReport;
use App\Models\Promo;
use App\Support\Activity;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public const ICONS = ['makanan-utama' => 'plate', 'camilan' => 'snack', 'minuman' => 'drink', 'paket-promo' => 'gift'];

    /**
     * Kategori katalog = gabungan kategori aktif dari semua toko aktif (dikelompokkan per slug).
     * Nama, ikon, urutan & status tampil mengikuti Master Kategori Admin bila slug-nya terdaftar.
     */
    public static function catalogCategories()
    {
        $master = CatalogCategory::map();

        return Category::query()
            ->where('is_active', true)
            ->whereHas('store', fn ($q) => $q->where('status', 'aktif'))
            ->whereHas('products', fn ($q) => $q->where('moderation_status', '!=', 'disembunyikan'))
            ->get(['slug', 'name'])
            ->unique('slug')
            ->reject(fn ($c) => $master->has($c->slug) && ! $master[$c->slug]->is_active)
            ->map(fn ($c) => [
                'slug' => $c->slug,
                'nama' => $master[$c->slug]->name ?? $c->name,
                'icon' => $master[$c->slug]->icon ?? (self::ICONS[$c->slug] ?? 'tag'),
                'sort' => $master->has($c->slug) ? $master[$c->slug]->sort : 900,
            ])
            ->sortBy([['sort', 'asc'], ['nama', 'asc']])
            ->map(fn ($c) => collect($c)->except('sort')->all())
            ->values();
    }

    public function index(Request $request)
    {
        $products = Product::published()
            ->with(['store', 'category', 'activeFlashSale'])
            ->orderByDesc('is_available')->orderByDesc('sold_count')->orderBy('name')
            ->get();

        $favoriteIds = $request->user()?->favoriteProducts()->pluck('products.id')->all() ?? [];

        return view('pages.katalog-menu', [
            'kategori' => self::catalogCategories(),
            'produk' => $products,
            'favoriteIds' => $favoriteIds,
            'initialCategory' => $request->query('kategori'),
            'initialSearch' => $request->query('q'),
        ]);
    }

    public function show(Request $request, Product $product)
    {
        abort_unless(
            $product->moderation_status !== 'disembunyikan' && $product->store?->isActive(),
            404
        );
        $product->load(['store', 'category', 'activeFlashSale']);

        $reviews = $product->reviews()->with('user')->where('status', '!=', 'disembunyikan')->latest()->limit(6)->get();

        $rekomendasi = Product::published()->with(['store', 'category', 'activeFlashSale'])
            ->whereKeyNot($product->id)
            ->where('is_available', true)
            ->orderByRaw('CASE WHEN store_id = ? THEN 0 ELSE 1 END', [$product->store_id])
            ->orderByDesc('sold_count')->limit(3)->get();

        $isFavorite = (bool) $request->user()?->favoriteProducts()->whereKey($product->id)->exists();
        $reported = (bool) $request->user() && ProductReport::where('product_id', $product->id)->where('user_id', $request->user()->id)->exists();

        return view('pages.detail-menu', compact('product', 'reviews', 'rekomendasi', 'isFavorite', 'reported'));
    }

    public function promo(Request $request)
    {
        $products = Product::published()->with(['store', 'category', 'activeFlashSale'])
            ->where('is_available', true)->get()
            ->filter(fn (Product $p) => $p->displayComparePrice() || $p->category?->slug === 'paket-promo')
            ->map(function (Product $p) {
                $p->promo_tipe = $p->category?->slug === 'paket-promo' ? 'paket' : 'murah';
                return $p;
            })->values();

        $flashSales = FlashSale::running()->with(['product.store', 'product.category'])
            ->whereHas('product', fn ($q) => $q->published()->where('is_available', true))
            ->orderBy('ends_at')->get();

        $upcoming = FlashSale::upcoming()->with('product.store')
            ->whereHas('product', fn ($q) => $q->published())
            ->orderBy('starts_at')->limit(4)->get();

        $vouchers = Promo::with('store')->where('is_active', true)
            ->whereDate('starts_at', '<=', today())->whereDate('ends_at', '>=', today())
            ->where(fn ($q) => $q->whereNull('store_id')->orWhereHas('store', fn ($s) => $s->where('status', 'aktif')))
            ->where(fn ($q) => $q->where('quota', 0)->orWhereColumn('used', '<', 'quota'))
            ->orderByRaw('CASE WHEN store_id IS NULL THEN 0 ELSE 1 END')->orderBy('ends_at')->get();

        $favoriteIds = $request->user()?->favoriteProducts()->pluck('products.id')->all() ?? [];
        $maxDiscount = max([0, ...$products->map->discountPercent()->all(), ...$flashSales->map(fn ($f) => (int) round((1 - $f->flash_price / max(1, $f->product->price)) * 100))->all()]);

        return view('pages.promo', compact('products', 'flashSales', 'upcoming', 'vouchers', 'favoriteIds', 'maxDiscount'));
    }

    public function report(Request $request, Product $product)
    {
        $data = $request->validate(['reason' => 'required|string|min:5|max:500']);
        $report = ProductReport::where('product_id', $product->id)->where('user_id', $request->user()->id)->first() ?? new ProductReport();
        $report->product_id = $product->id;
        $report->user_id = $request->user()->id;
        $report->reason = $data['reason'];
        $report->save();

        if ($product->moderation_status === 'tayang') {
            $product->forceFill(['moderation_status' => 'dilaporkan', 'moderation_reason' => $data['reason']])->save();
        }
        Activity::log('Laporkan produk', $product->name, $data['reason'], $product);

        return back()->with('status', 'Terima kasih, laporan menu sudah dikirim ke Admin.');
    }
}
