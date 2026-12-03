<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'nama' => 'Funfull',
        'deskripsi' => 'Marketplace kuliner multi-vendor',
        'email' => 'bantuan@funfull.test',
        'telepon' => '',
        'syarat' => '',
        'privasi' => '',
        'logo' => '',
        'biaya_layanan' => '2000',
        'instagram' => '',
        'facebook' => '',
        'tiktok' => '',
    ];

    public static function allValues(): array
    {
        $stored = Cache::rememberForever('funfull.settings', fn () => static::query()->pluck('value', 'key')->all());
        return array_merge(self::DEFAULTS, $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::allValues()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        Cache::forget('funfull.settings');
    }

    public static function serviceFee(): int
    {
        return max(0, (int) static::get('biaya_layanan', 2000));
    }
}
