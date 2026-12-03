<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('funfull:account {role} {--store= : Nama toko (khusus seller)}', function () {
    $role = $this->argument('role');
    if (!in_array($role, ['admin', 'seller'], true)) { $this->error('Role harus admin atau seller.'); return 1; }
    $name = $this->ask('Nama');
    $email = $this->ask('Email');
    $password = $this->secret('Password (minimal 8 karakter)');
    if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email)>191 || strlen((string)$password)<8) { $this->error('Data akun tidak valid.'); return 1; }
    if (\App\Models\User::where('email', $email)->exists()) { $this->error('Email sudah terdaftar. Gunakan email lain.'); return 1; }
    $user = new \App\Models\User(['name'=>$name,'email'=>$email,'password'=>$password]);
    $user->role = $role;
    $user->status = 'aktif';
    if ($role === 'admin') {
        $user->admin_role = 'Super Admin';
    }
    $user->save();
    if ($role === 'seller') {
        // akun seller dari terminal langsung punya toko aktif (tanpa verifikasi)
        $storeName = $this->option('store') ?: $this->ask('Nama toko', $name.' Kitchen');
        $store = new \App\Models\Store(['name' => $storeName, 'owner_name' => $name, 'is_open' => true, 'main_category' => 'Aneka Kuliner']);
        $store->user_id = $user->id;
        $store->status = 'aktif';
        $store->verified_at = now();
        $store->save();
        $store->ensureDefaultCategories();
    }
    \App\Support\Activity::log('Buat akun via terminal', $email, 'Role '.$role, $user, $user);
    $this->info('Akun '.$role.' berhasil dibuat.');
    return 0;
})->purpose('Buat akun admin atau seller melalui terminal lokal');


/*
| Penjadwalan Funfull. Jalankan `php artisan schedule:work` saat development,
| atau cron `* * * * * php artisan schedule:run` (Task Scheduler di Windows) di server.
*/
Schedule::command('funfull:kedaluwarsa-pembayaran')->everyMinute()->withoutOverlapping();
Schedule::command('funfull:ringkasan-harian')->dailyAt('21:00');
