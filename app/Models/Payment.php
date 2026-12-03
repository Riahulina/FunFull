<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu pembayaran untuk satu checkout (gabungan beberapa pesanan dari toko berbeda). */
class Payment extends Model
{
    public const STATUS = [
        'menunggu' => 'Menunggu pembayaran', 'lunas' => 'Lunas', 'kedaluwarsa' => 'Kedaluwarsa',
        'gagal' => 'Gagal', 'dibatalkan' => 'Dibatalkan', 'cod' => 'Bayar di tempat',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['payload' => 'array', 'expires_at' => 'datetime', 'paid_at' => 'datetime', 'amount' => 'integer'];
    }

    public function getRouteKeyName(): string { return 'code'; }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }

    public function isPending(): bool { return $this->status === 'menunggu'; }
    public function isCod(): bool { return $this->method === 'cod'; }
    public function statusLabel(): string { return self::STATUS[$this->status] ?? $this->status; }
    public function methodLabel(): string { return Order::PAYMENT_METHODS[$this->method] ?? strtoupper($this->method); }
}
