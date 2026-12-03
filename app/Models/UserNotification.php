<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotification extends Model
{
    protected $fillable = ['title', 'body', 'url', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public static function send(?int $userId, string $title, ?string $body = null, ?string $url = null): void
    {
        if (! $userId) return;
        $n = new static(['title' => $title, 'body' => $body, 'url' => $url]);
        $n->user_id = $userId;
        $n->save();
    }
}
