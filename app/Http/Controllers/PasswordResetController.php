<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Activity;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Lupa password memakai broker bawaan Laravel (tabel password_reset_tokens).
 * MAIL_MAILER=log → tautan reset tercatat di storage/logs/laravel.log saat development.
 */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('pages.lupa-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Tunggu sebentar sebelum meminta tautan lagi.'])->onlyInput('email');
        }

        $user = User::where('email', $request->email)->first();
        Activity::log('Minta reset password', $request->email, null, $user, $user);

        // pesan sama untuk email terdaftar / tidak, supaya tidak membocorkan data akun
        return back()->with('status', 'Jika email terdaftar, tautan reset password sudah dikirim.');
    }

    public function edit(Request $request, string $token)
    {
        return view('pages.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
                Activity::log('Reset password', $user->email, null, $user, $user);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan masuk.')
            : back()->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.'])->onlyInput('email');
    }
}
