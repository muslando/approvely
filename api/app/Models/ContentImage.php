<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** An AI image of a content. Immutable: replacing an image creates a new row. */
#[Fillable(['content_id', 'data', 'mime', 'prompt'])]
#[Hidden(['data'])]
class ContentImage extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Content images are immutable.'));
    }

    public static function store(Content $content, string $bytes, string $mime, ?string $prompt): self
    {
        return self::create([
            'content_id' => $content->id,
            'data' => base64_encode($bytes),
            'mime' => $mime,
            'prompt' => $prompt,
        ]);
    }

    public function bytes(): string
    {
        return (string) base64_decode($this->data, true);
    }

    /** @return BelongsTo<Content, $this> */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }
}
