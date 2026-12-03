<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Warning extends Model
{
    protected $fillable = ['recipient_id', 'admin_id', 'reason'];

    public function subject(): MorphTo { return $this->morphTo(); }
    public function admin(): BelongsTo { return $this->belongsTo(User::class, 'admin_id'); }
    public function recipient(): BelongsTo { return $this->belongsTo(User::class, 'recipient_id'); }
}
