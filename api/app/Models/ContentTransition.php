<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Database\Factories\ContentTransitionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only audit log of status changes. */
#[Fillable(['content_id', 'from_status', 'to_status', 'user_id', 'note', 'body_snapshot', 'image_id', 'version'])]
class ContentTransition extends Model
{
    /** @use HasFactory<ContentTransitionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'from_status' => ContentStatus::class,
            'to_status' => ContentStatus::class,
            'version' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Content transitions are append-only.'));
        static::deleting(fn () => throw new LogicException('Content transitions are append-only.'));
    }

    /** @return BelongsTo<Content, $this> */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
