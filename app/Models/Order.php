<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS = [
        'menunggu' => ['Menunggu', 'orange'],
        'diproses' => ['Diproses', 'yellow'],
        'siap' => ['Siap Diambil', 'blue'],
        'selesai' => ['Selesai', 'green'],
        'dibatalkan' => ['Dibatalkan', 'red'],
    ];

    /** Transisi status yang boleh dilakukan seller. */
    public const NEXT = ['menunggu' => 'diproses', 'diproses' => 'siap', 'siap' => 'selesai'];

    public const PAYMENT_METHODS = [
        'bca' => 'Transfer BCA', 'bri' => 'Transfer BRI', 'dana' => 'DANA',
        'shopeepay' => 'ShopeePay', 'qris' => 'QRIS', 'cod' => 'COD',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime', 'ready_at' => 'datetime', 'completed_at' => 'datetime',
            'cancelled_at' => 'datetime', 'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function promo(): BelongsTo { return $this->belongsTo(Promo::class); }
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }
    public function complaints(): HasMany { return $this->hasMany(Complaint::class); }

    public function statusLabel(): string
    {
        if ($this->status === 'siap' && $this->order_type === 'delivery') return 'Sedang Diantar';
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusTone(): string { return self::STATUS[$this->status][1] ?? 'yellow'; }

    /** Kelas pill di halaman pelanggan (completed | processing | cancelled). */
    public function customerClass(): string
    {
        return match ($this->status) { 'selesai' => 'completed', 'dibatalkan' => 'cancelled', default => 'processing' };
    }

    public function typeLabel(): string { return $this->order_type === 'delivery' ? 'Delivery' : 'Pick Up'; }

    public function paymentLabel(): string
    {
        $m = self::PAYMENT_METHODS[$this->payment_method] ?? strtoupper($this->payment_method);
        $s = match ($this->payment_status) {
            'lunas' => 'Lunas', 'dikembalikan' => 'Dana dikembalikan', 'menunggu_refund' => 'Menunggu pengembalian dana',
            default => $this->payment_method === 'cod' ? 'Bayar di tempat' : 'Menunggu pembayaran',
        };
        return $m.' · '.$s;
    }

    public function itemsSummary(): string
    {
        return $this->items->map(fn ($i) => $i->qty.'x '.$i->product_name)->implode(', ');
    }

    public function canBeCancelledByCustomer(): bool { return $this->status === 'menunggu' && $this->payment_status === 'belum_bayar'; }

    /** Pesanan non-COD baru boleh diproses toko setelah lunas. */
    public function awaitingPayment(): bool
    {
        return $this->payment_method !== 'cod' && $this->payment_status === 'belum_bayar' && $this->status !== 'dibatalkan';
    }

    public function canBeReviewed(): bool { return $this->status === 'selesai'; }

    public function canComplain(): bool
    {
        return in_array($this->status, ['diproses', 'siap', 'selesai'], true)
            && ! $this->complaints()->whereIn('status', ['baru', 'ditinjau'])->exists();
    }
}
