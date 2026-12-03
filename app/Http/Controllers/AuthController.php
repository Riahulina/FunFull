<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $known = User::where('email', $credentials['email'])->first();
            Activity::log('Login gagal', $credentials['email'], 'Email atau password salah', $known, $known);
            return back()->withErrors(['email' => 'Email atau password tidak sesuai.'])->onlyInput('email');
        }

        $user = $request->user();
        if (! $user->isActive()) {
            Activity::log('Login ditolak', $user->email, 'Akun nonaktif', $user, $user);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return back()->withErrors(['email' => 'Akun Anda dinonaktifkan oleh Admin. Hubungi layanan bantuan Funfull.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        Activity::log('Login', $user->email, 'Login sebagai '.$user->roleLabel(), $user, $user);

        return $this->home($request);
    }

    public function home(Request $request)
    {
        $intended = $request->session()->pull('url.intended');
        $user = $request->user();
        if ($intended && $user->isCustomer()) {
            return redirect($intended);
        }
        return redirect(match ($user->role) {
            'admin' => '/admin/dashboard',
            'seller' => '/seller/dashboard',
            default => '/',
        });
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:191|unique:users,email',
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => 'required|string|min:8|confirmed',
            'terms' => 'accepted',
        ], [
            'email.unique' => 'Email sudah terdaftar.',
            'phone.regex' => 'Nomor telepon tidak valid.',
            'terms.accepted' => 'Setujui syarat dan ketentuan terlebih dahulu.',
        ]);
        unset($data['terms']);

        $user = new User($data);
        $user->role = 'customer';
        $user->status = 'aktif';
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();
        Activity::log('Registrasi', $user->email, 'Pendaftaran akun pelanggan', $user, $user);

        $intended = $request->session()->pull('url.intended');
        return redirect($intended ?: '/');
    }

    public function logout(Request $request)
    {
        if ($user = $request->user()) {
            Activity::log('Logout', $user->email, null, $user, $user);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
