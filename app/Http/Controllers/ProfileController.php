<?php

namespace App\Http\Controllers;

use App\Models\PlatformReview;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        return view('pages.profil', [
            'user' => $user,
            'platformReview' => $user->platformReview,
            'orderCount' => $user->orders()->count(),
            'notifications' => $user->userNotifications()->latest()->limit(10)->get(),
            'activities' => $user->activities()->latest('created_at')->limit(8)->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ]);
        $user->fill($data)->save();
        Activity::log('Ubah profil', $user->email, null, $user);
        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini salah.']);
        }
        $user->password = $request->password;
        $user->save();
        Activity::log('Ubah password', $user->email, null, $user);
        return back()->with('status', 'Password berhasil diubah.');
    }
}
