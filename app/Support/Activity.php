<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pencatat aktivitas pengguna (audit server). Dipanggil dari controller/service.
 * Contoh: Activity::log('Login', 'Akun', 'Login berhasil');
 */
class Activity
{
    public static function log(string $action, ?string $target = null, ?string $description = null, ?Model $subject = null, ?User $user = null): ActivityLog
    {
        $user ??= auth()->user();
        $request = request();

        return ActivityLog::create([
            'user_id' => $user?->id,
            'actor_name' => $user?->name ?? 'Tamu',
            'actor_role' => $user?->role ?? 'guest',
            'action' => Str::limit($action, 60, ''),
            'target' => $target ? Str::limit($target, 250, '') : null,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'created_at' => now(),
        ]);
    }
}
