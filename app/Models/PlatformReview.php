<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Ulasan pengguna (pelanggan/seller) tentang platform Funfull itu sendiri. */
class PlatformReview extends Model
{
    protected $fillable = ['rating', 'title', 'comment'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function warnings(): MorphMany { return $this->morphMany(Warning::class, 'subject'); }

    public function statusLabel(): string
    {
        return $this->status === 'disembunyikan' ? 'Disembunyikan' : 'Tayang';
    }
}
