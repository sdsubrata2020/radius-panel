<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $type, string $message, ?array $meta = null, ?int $userId = null): self
    {
        return static::query()->create([
            'type' => $type,
            'message' => $message,
            'meta' => $meta,
            'user_id' => $userId ?? auth()->id(),
        ]);
    }
}
