<?php

namespace App\Domain\Approval;

use App\Domain\Ai\ImageData;
use App\Domain\Approval\Exceptions\ContentLockedException;
use App\Models\Content;
use App\Models\ContentImage;
use Illuminate\Support\Facades\DB;

/** Sets or clears a content's image under the same lock rule as its text. */
final class ContentImages
{
    /** @throws ContentLockedException */
    public function assertEditable(Content $content): void
    {
        if (! $content->status->isEditable()) {
            throw new ContentLockedException($content->status);
        }
    }

    /** @throws ContentLockedException */
    public function attach(Content $content, ImageData $image, ?string $prompt): void
    {
        DB::transaction(function () use ($content, $image, $prompt) {
            $locked = $this->lock($content);
            $row = ContentImage::store($locked, $image->bytes, $image->mime, $prompt);
            $locked->forceFill(['image_id' => $row->id])->save();
        });
    }

    /** @throws ContentLockedException */
    public function detach(Content $content): void
    {
        DB::transaction(fn () => $this->lock($content)->forceFill(['image_id' => null])->save());
    }

    /** Re-read under a row lock: the status may have changed since the request started. */
    private function lock(Content $content): Content
    {
        $locked = Content::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($content->id);
        $this->assertEditable($locked);

        return $locked;
    }
}
