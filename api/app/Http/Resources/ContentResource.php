<?php

namespace App\Http\Resources;

use App\Domain\Approval\TransitionRule;
use App\Domain\Approval\TransitionRules;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Content */
class ContentResource extends JsonResource
{
    private bool $detailed = false;

    public function detailed(): static
    {
        $this->detailed = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'is_editable' => $this->status->isEditable(),
            'due_date' => $this->due_date?->toDateString(),
            'is_overdue' => $this->is_overdue,
            'version' => $this->version,
            'tone' => $this->tone,
            'brief' => $this->brief,
            'body' => $this->body,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'customer' => $this->whenLoaded('customer', fn () => ['id' => $this->customer->id, 'name' => $this->customer->name]),
            'assignee' => $this->whenLoaded('assignee', fn () => ['id' => $this->assignee->id, 'name' => $this->assignee->name]),
        ];

        if ($this->detailed) {
            $data['allowed_actions'] = array_map(
                fn (TransitionRule $rule) => ['action' => $rule->action, 'to' => $rule->to->value],
                TransitionRules::allowedFor($this->resource, $request->user()),
            );
            $data['transitions'] = TransitionResource::collection($this->transitions()->with('user')->get());
        }

        return $data;
    }
}
