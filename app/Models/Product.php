<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    public const PLACEHOLDER = 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=600&auto=format&fit=crop&q=80';

    protected $fillable = ['category_id', 'name', 'description', 'price', 'compare_price', 'stock', 'is_available', 'image', 'badge'];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'price' => 'integer',
            'compare_price' => 'integer',
            'stock' => 'integer',
            'rating_avg' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $p) {
            if (! $p->slug) $p->slug = static::uniqueSlug($p->name);
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'menu';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }
        return $slug;
    }

    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function flashSales(): HasMany { return $this->hasMany(FlashSale::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }
    public function reports(): HasMany { return $this->hasMany(ProductReport::class); }
    public function warnings(): MorphMany { return $this->morphMany(Warning::class, 'subject'); }

    public function activeFlashSale(): HasOne
    {
        // hasOne + urutan id desc: saat eager load, flash sale terbaru yang sedang berjalan yang dipakai
        return $this->hasOne(FlashSale::class)->running()->orderByDesc('flash_sales.id');
    }

    /** Produk yang boleh tampil di katalog publik. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('moderation_status', '!=', 'disembunyikan')
            ->whereHas('store', fn ($s) => $s->where('status', 'aktif'))
            ->where(fn ($w) => $w->whereNull('category_id')->orWhereHas('category', fn ($c) => $c->where('is_active', true)
                ->whereNotIn('slug', CatalogCategory::map()->where('is_active', false)->keys()->all())));
    }

    public function isOrderable(): bool
    {
        return $this->is_available && $this->stock > 0 && $this->moderation_status !== 'disembunyikan'
            && $this->store?->isActive() && $this->store?->is_open;
    }

    public function imageUrl(): string
    {
        if (! $this->image) return self::PLACEHOLDER;
        return Str::startsWith($this->image, ['http://', 'https://']) ? $this->image : Storage::disk('public')->url($this->image);
    }

    /** Harga efektif (flash sale bila sedang berjalan dan kuota masih ada). */
    public function effectivePrice(): int
    {
        $fs = $this->relationLoaded('activeFlashSale') ? $this->activeFlashSale : $this->activeFlashSale()->first();
        return $fs && $fs->remaining() > 0 ? $fs->flash_price : $this->price;
    }

    /** Harga coret yang ditampilkan (harga normal ketika flash sale, atau compare_price). */
    public function displayComparePrice(): ?int
    {
        $current = $this->effectivePrice();
        if ($current < $this->price) return $this->price;
        return $this->compare_price && $this->compare_price > $this->price ? $this->compare_price : null;
    }

    public function discountPercent(): int
    {
        $old = $this->displayComparePrice();
        return $old ? (int) round((1 - $this->effectivePrice() / $old) * 100) : 0;
    }

    public function recalculateRating(): void
    {
        $agg = $this->reviews()->where('status', '!=', 'disembunyikan')->selectRaw('AVG(rating) a, COUNT(*) c')->first();
        $this->forceFill(['rating_avg' => round((float) $agg->a, 2), 'rating_count' => (int) $agg->c])->saveQuietly();
    }

    public function moderationLabel(): string
    {
        return ['tayang' => 'Tayang', 'dilaporkan' => 'Dilaporkan', 'disembunyikan' => 'Disembunyikan'][$this->moderation_status] ?? 'Tayang';
    }
}
