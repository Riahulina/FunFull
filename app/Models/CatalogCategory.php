<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Master kategori katalog (diatur Admin). Kategori toko dikelompokkan ke master lewat slug. */
class CatalogCategory extends Model
{
    public const ICONS = ['plate' => 'Piring', 'snack' => 'Camilan', 'drink' => 'Minuman', 'gift' => 'Paket', 'tag' => 'Label'];
    public const TONES = ['orange', 'yellow', 'green', 'blue', 'red'];

    protected $fillable = ['slug', 'name', 'tagline', 'icon', 'tone', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('funfull.catalog-master'));
        static::deleted(fn () => Cache::forget('funfull.catalog-master'));
    }

    /**
     * Master kategori per slug (objek ringan: slug, name, tagline, icon, tone, is_active, sort).
     * Yang di-cache hanya array biasa — cache Laravel 12 tidak meng-unserialize objek Eloquent.
     *
     * @return \Illuminate\Support\Collection<string, object>
     */
    public static function map()
    {
        $rows = Cache::rememberForever('funfull.catalog-master', fn () => static::orderBy('sort')->orderBy('name')
            ->get(['slug', 'name', 'tagline', 'icon', 'tone', 'is_active', 'sort'])
            ->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->name, 'tagline' => $c->tagline, 'icon' => $c->icon, 'tone' => $c->tone, 'is_active' => (bool) $c->is_active, 'sort' => (int) $c->sort])
            ->all());

        return collect($rows)->map(fn (array $r) => (object) $r)->keyBy('slug');
    }
}
