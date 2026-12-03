<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlashSale extends Model
{
    protected $fillable = ['product_id', 'flash_price', 'quota', 'max_per_order', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }

    public function scopeRunning(Builder $q): Builder
    {
        $now = now();
        return $q->where('flash_sales.is_active', true)
            ->where('flash_sales.starts_at', '<=', $now)
            ->where('flash_sales.ends_at', '>', $now)
            ->whereColumn('flash_sales.sold', '<', 'flash_sales.quota');
    }

    public function scopeUpcoming(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('starts_at', '>', now());
    }

    public function remaining(): int { return max(0, $this->quota - $this->sold); }

    public function isRunning(): bool
    {
        return $this->is_active && $this->starts_at <= now() && $this->ends_at > now() && $this->remaining() > 0;
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) return 'Nonaktif';
        if ($this->ends_at <= now()) return 'Berakhir';
        if ($this->remaining() === 0) return 'Habis';
        if ($this->starts_at > now()) return 'Terjadwal';
        return 'Berlangsung';
    }
}
