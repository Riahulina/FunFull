<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayoutSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    public static function getValue(string $key, $default = null)
    {
        $row = static::query()->find($key);
        return $row && $row->value !== null ? $row->value : $default;
    }

    public static function setValue(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    public static function commissionPercent(): float
    {
        return (float) static::getValue('commission_percent', config('withdrawal.commission_percent'));
    }

    public static function holdDays(): int
    {
        return (int) static::getValue('hold_days', config('withdrawal.hold_days'));
    }
}
