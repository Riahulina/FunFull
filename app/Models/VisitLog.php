<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu kejadian aktivitas pengunjung (lihat halaman, cari, tambah keranjang, pesan). */
class VisitLog extends Model
{
    public $timestamps = false;   // hanya created_at, diisi database / pencatat

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
