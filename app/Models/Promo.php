<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promo extends Model
{
    protected $fillable = ['title', 'code', 'label', 'type', 'value', 'min_order', 'max_discount', 'quota', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'is_active' => 'boolean'];
    }

    public function store(): BelongsTo { return $this->belongsTo(Store::class); }

    /** Voucher platform berlaku untuk semua toko (store_id null). */
    public function isPlatform(): bool { return $this->store_id === null; }

    public function scopeLabel(): string { return $this->isPlatform() ? 'Semua Toko Mitra' : ($this->store?->name ?? '-'); }

    public function isUsable(): bool
    {
        $today = now()->startOfDay();
        return $this->is_active && $this->starts_at <= $today && $this->ends_at >= $today
            && ($this->quota === 0 || $this->used < $this->quota);
    }

    public function discountFor(int $subtotal): int
    {
        if ($subtotal < $this->min_order) return 0;
        $d = $this->type === 'persen' ? (int) floor($subtotal * $this->value / 100) : $this->value;
        if ($this->max_discount) $d = min($d, $this->max_discount);
        return min($d, $subtotal);
    }

    public function valueLabel(): string
    {
        return $this->type === 'persen' ? $this->value.'%' : 'Rp'.number_format($this->value, 0, ',', '.');
    }
}
