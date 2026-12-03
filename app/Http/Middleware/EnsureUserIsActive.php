<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Akun yang dinonaktifkan Admin langsung dikeluarkan dari sesi. */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) abort(403, 'Akun dinonaktifkan.');
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan oleh Admin. Hubungi layanan bantuan Funfull.']);
        }
        return $next($request);
    }
}
