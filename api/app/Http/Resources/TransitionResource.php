<?php

namespace App\Http\Resources;

use App\Models\ContentTransition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ContentTransition */
class TransitionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'content_id' => $this->content_id,
            'content_title' => $this->whenLoaded('content', fn () => $this->content->title),
            'content_customer' => $this->whenLoaded('content', fn () => $this->content->relationLoaded('customer') ? $this->content->customer?->name : null),
            'from' => $this->from_status?->value,
            'to' => $this->to_status->value,
            'from_label' => $this->from_status?->label(),
            'to_label' => $this->to_status->label(),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'avatar_url' => $this->user->avatar_url,
                'role' => $this->user->role->value,
            ]),
            'note' => $this->note,
            'version' => $this->version,
            'body_snapshot' => $this->body_snapshot,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
