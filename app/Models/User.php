<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // role & status sengaja tidak fillable agar tidak bisa diisi lewat form publik
    protected $fillable = ['name', 'email', 'password', 'phone'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function store(): HasOne { return $this->hasOne(Store::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }
    public function platformReview(): HasOne { return $this->hasOne(PlatformReview::class); }
    public function complaints(): HasMany { return $this->hasMany(Complaint::class); }
    public function userNotifications(): HasMany { return $this->hasMany(UserNotification::class); }
    public function activities(): HasMany { return $this->hasMany(ActivityLog::class); }
    public function favoriteProducts(): BelongsToMany { return $this->belongsToMany(Product::class, 'favorites')->withTimestamps(); }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isSuperAdmin(): bool { return $this->role === 'admin' && in_array($this->admin_role, [null, 'Super Admin'], true); }
    public function isSeller(): bool { return $this->role === 'seller'; }
    public function isCustomer(): bool { return $this->role === 'customer'; }
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    public function isActive(): bool { return ($this->status ?? 'aktif') === 'aktif'; }

    public function roleLabel(): string
    {
        return match ($this->role) { 'admin' => 'Admin', 'seller' => 'Seller', default => 'Pelanggan' };
    }
}
