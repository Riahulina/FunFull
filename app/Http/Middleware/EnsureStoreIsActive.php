<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Panel Seller hanya untuk toko yang sudah diverifikasi Admin dan tidak ditangguhkan. */
class EnsureStoreIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->user()?->store;
        if (! $store || ! $store->isActive()) {
            if ($request->expectsJson()) abort(403, 'Toko belum aktif.');
            return redirect()->route('seller.status');
        }
        $request->attributes->set('store', $store);
        return $next($request);
    }
}
