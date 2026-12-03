<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Complaint extends Model
{
    public const STATUS = [
        'baru' => 'Baru', 'ditinjau' => 'Ditinjau', 'selesai' => 'Selesai',
        'refund_disetujui' => 'Refund disetujui', 'refund_ditolak' => 'Refund ditolak',
    ];

    protected $fillable = ['title', 'description', 'refund_amount'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }

    public const REFUND_STATUS = [
        'tidak_ada' => '-', 'menunggu_proses' => 'Menunggu diproses payment gateway', 'diproses' => 'Dana sudah dikembalikan', 'gagal' => 'Pengembalian dana gagal',
    ];

    public function statusLabel(): string { return self::STATUS[$this->status] ?? $this->status; }

    public function fromSeller(): bool { return $this->reporter_type === 'seller'; }

    public function refundStatusLabel(): string { return self::REFUND_STATUS[$this->refund_status] ?? $this->refund_status; }

    public function isOpen(): bool { return in_array($this->status, ['baru', 'ditinjau'], true); }

    /** Label status versi halaman refund Seller. */
    public function refundLabel(): string
    {
        return $this->isOpen() ? 'Menunggu keputusan' : $this->statusLabel();
    }

    public function evidenceUrl(): ?string
    {
        return $this->evidence_path ? route('complaints.evidence', $this) : null;
    }

    public function evidenceExists(): bool
    {
        return $this->evidence_path && Storage::disk('local')->exists($this->evidence_path);
    }
}
