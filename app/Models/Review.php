<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Review extends Model
{
    protected $fillable = ['rating', 'comment'];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saved(fn (Review $r) => $r->product?->recalculateRating());
        static::deleted(fn (Review $r) => $r->product?->recalculateRating());
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function orderItem(): BelongsTo { return $this->belongsTo(OrderItem::class); }
    public function warnings(): MorphMany { return $this->morphMany(Warning::class, 'subject'); }

    public function statusLabel(): string
    {
        return ['tayang' => 'Tayang', 'dilaporkan' => 'Dilaporkan', 'disembunyikan' => 'Disembunyikan'][$this->status] ?? 'Tayang';
    }
}
