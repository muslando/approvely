<?php

namespace App\Http\Resources;

use App\Models\Content;
use App\Models\ContentImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A gallery item: the content's visible image plus enough of the content to label it.
 * Expects the `visibleImage` relation set by MediaController.
 *
 * @mixin Content
 */
class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var ContentImage $image */
        $image = $this->getRelation('visibleImage');

        return [
            'id' => $image->id,
            'url' => $this->imageUrl($image->id),
            // The scene prompt is agency working material, not something the client reviews.
            'prompt' => $request->user()->isClient() ? null : $image->prompt,
            'created_at' => $image->created_at?->toIso8601String(),
            'content' => [
                'id' => $this->id,
                'title' => $this->title,
                'type' => $this->type->value,
                'status' => $this->status->value,
                'version' => $this->version,
            ],
            'customer' => ['id' => $this->customer->id, 'name' => $this->customer->name],
        ];
    }
}
