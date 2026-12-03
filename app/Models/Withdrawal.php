<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    public const PENDING = 'pending';
    public const TRANSFERRED = 'transferred';
    public const REJECTED = 'rejected';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function processor(): BelongsTo { return $this->belongsTo(User::class, 'processed_by'); }

    public function isPending(): bool { return $this->status === self::PENDING; }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::PENDING => 'Menunggu',
            self::TRANSFERRED => 'Sudah ditransfer',
            self::REJECTED => 'Ditolak',
            default => $this->status,
        };
    }
}
