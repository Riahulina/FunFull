<?php

namespace App\Http\Controllers;

use App\Models\FlashSale;
use App\Models\PlatformReview;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $flashSales = FlashSale::running()
            ->with(['product.store', 'product.category'])
            ->whereHas('product', fn ($q) => $q->published()->where('is_available', true))
            ->orderBy('ends_at')->limit(8)->get();

        $platformReviews = PlatformReview::with('user')->where('status', 'tayang')->latest()->limit(6)->get();
        $platformStats = PlatformReview::where('status', 'tayang')->selectRaw('AVG(rating) a, COUNT(*) c')->first();

        $popular = Product::published()->with(['store', 'category', 'activeFlashSale'])
            ->where('is_available', true)->orderByDesc('sold_count')->limit(4)->get();

        return view('pages.beranda', compact('flashSales', 'platformReviews', 'platformStats', 'popular'));
    }
}
