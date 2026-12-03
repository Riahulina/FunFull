<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Store extends Model
{
    public const STATUS_LABELS = ['menunggu' => 'Menunggu', 'aktif' => 'Aktif', 'ditolak' => 'Ditolak', 'ditangguhkan' => 'Ditangguhkan'];

    public const DEFAULT_CATEGORIES = [
        ['Makanan Utama', 'Hidangan berat seperti burger, pizza, dan nasi spesial.'],
        ['Camilan', 'Kue, kentang goreng, nugget, dan jajanan ringan.'],
        ['Minuman', 'Kopi dingin, jus buah segar, dan aneka teh.'],
        ['Paket Promo', 'Kombinasi menu makan + minum harga lebih hemat.'],
    ];

    protected $fillable = [
        'name',
        'owner_name',
        'phone',
        'address',
        'hours',
        'main_category',
        'description',
        'logo',
        'is_open',
        'bank_name',
        'bank_account',
        'bank_holder',
        'notification_prefs',
    ];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'verified_at' => 'datetime',
            'notification_prefs' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Store $store) {
            if (! $store->slug) {
                $store->slug = static::uniqueSlug($store->name);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'toko';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
    public function flashSales(): HasMany
    {
        return $this->hasMany(FlashSale::class);
    }
    public function promos(): HasMany
    {
        return $this->hasMany(Promo::class);
    }
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
    public function warnings(): MorphMany
    {
        return $this->morphMany(Warning::class, 'subject');
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'aktif');
    }

    public function isActive(): bool
    {
        return $this->status === 'aktif';
    }
    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo) return null;
        return Str::startsWith($this->logo, ['http://', 'https://']) ? $this->logo : Storage::disk('public')->url($this->logo);
    }

    public function pref(string $key, bool $default = false): bool
    {
        return (bool) data_get($this->notification_prefs, $key, $default);
    }

    /** Membuat kategori bawaan saat toko disetujui / dibuat. */
    public function ensureDefaultCategories(): void
    {
        if ($this->categories()->exists()) return;
        foreach (self::DEFAULT_CATEGORIES as [$name, $desc]) {
            $this->categories()->create(['name' => $name, 'slug' => Str::slug($name), 'description' => $desc, 'is_active' => true]);
        }
    }
    public function withdrawals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Withdrawal::class);
    }
}
