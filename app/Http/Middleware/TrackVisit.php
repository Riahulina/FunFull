<?php

namespace App\Http\Middleware;

use App\Models\Product;
use App\Services\VisitTracker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mencatat kunjungan situs publik untuk Analitik Pengunjung Admin.
 * Pengunjung anonim dikenali lewat cookie acak "ff_vid" (tanpa IP).
 */
class TrackVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $visitor = (string) $request->cookie('ff_vid');
        $isNew = ! Str::isUuid($visitor);
        if ($isNew) $visitor = (string) Str::uuid();
        $request->attributes->set('visitor_id', $visitor);

        $response = $next($request);

        if ($isNew) {
            $response->headers->setCookie(cookie('ff_vid', $visitor, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'));
        }

        try {
            $this->log($request, $response);
        } catch (Throwable $e) {
            report($e);   // analitik tidak boleh membuat halaman error
        }

        return $response;
    }

    private function log(Request $request, Response $response): void
    {
        if (! VisitTracker::shouldTrack($request)) return;

        $name = $request->route()?->getName();
        $tracker = app(VisitTracker::class);

        // Pesan berhasil dibuat: POST pembayaran lalu redirect membawa flash order_success
        if ($name === 'checkout.place') {
            if ($response->isRedirection() && $request->hasSession() && $request->session()->has('order_success')) {
                $tracker->record($request, 'order', ['page' => 'Pembayaran']);
            }
            return;
        }

        if ($response->getStatusCode() >= 400) return;

        // Tambah ke keranjang (AJAX/JSON)
        if ($name === 'cart.add' && $request->isMethod('POST')) {
            $id = (int) $request->input('product_id');
            $tracker->record($request, 'cart', ['page' => 'Keranjang', 'product_id' => $id > 0 && Product::whereKey($id)->exists() ? $id : null]);
            return;
        }

        // Lihat halaman (hanya GET halaman penuh, bukan AJAX)
        if (! $request->isMethod('GET') || $request->expectsJson() || $response->isRedirection() || ! isset(VisitTracker::PAGES[$name])) return;

        $data = ['page' => VisitTracker::PAGES[$name]];
        if ($name === 'menu.show') {
            $product = $request->route('product');
            $data['product_id'] = $product instanceof Product ? $product->id : null;
        }
        $tracker->record($request, 'view', $data);

        // Pencarian lewat tautan ?q=... (pencarian ketik langsung dicatat TrackController)
        if ($name === 'catalog' && ($keyword = VisitTracker::cleanKeyword($request->query('q')))) {
            $tracker->record($request, 'search', ['page' => 'Katalog Menu', 'keyword' => $keyword]);
        }
    }
}
