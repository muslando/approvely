<?php

namespace App\Http\Resources;

use App\Domain\Approval\TransitionRule;
use App\Domain\Approval\TransitionRules;
use App\Enums\ContentStatus;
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
        $isClient = (bool) $request->user()?->isClient();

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
            'body' => $isClient ? $this->submittedBody() : $this->body,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'revision_note' => $this->status === ContentStatus::RevisionRequested ? $this->latestRevision?->note : null,
            'customer' => $this->whenLoaded('customer', fn () => ['id' => $this->customer->id, 'name' => $this->customer->name]),
            'assignee' => $this->whenLoaded('assignee', fn () => ['id' => $this->assignee->id, 'name' => $this->assignee->name, 'avatar_url' => $this->assignee->avatar_url]),
            // On lists too, so the board can offer only the moves this user may make (pure rule check, no queries).
            'allowed_actions' => array_map(
                fn (TransitionRule $rule) => ['action' => $rule->action, 'to' => $rule->to->value],
                TransitionRules::allowedFor($this->resource, $request->user()),
            ),
        ];

        // A client sees the submitted image, which needs history: lists get it only when the query
        // added it as a subquery (Content::withSubmittedImage), so they stay one query per page.
        if (! $isClient) {
            $data['image_url'] = $this->imageUrl($this->image_id);
        } elseif (array_key_exists('submitted_image_id', $this->resource->getAttributes())) {
            $data['image_url'] = $this->imageUrl($this->submitted_image_id);
        }

        if ($this->detailed) {
            $data['image_url'] ??= $this->imageUrl($this->submittedImageId());
            $data['transitions'] = TransitionResource::collection(
                $this->transitions()->with('user')
                    // Draft-era history (creation row, draft text) is never shown to clients.
                    ->when($isClient, fn ($q) => $q->whereNotNull('from_status'))
                    ->get()
            );
        }

        return $data;
    }

    /**
     * What the client actually received for review. While a revision is in
     * progress the AM edits `body` in place; the client keeps seeing the
     * last submitted version until it is resubmitted.
     */
    /** The image of the last submission: what the client reviews or has approved. */
    private function submittedImageId(): ?int
    {
        return $this->transitions()
            ->where('to_status', ContentStatus::InReview->value)
            ->value('image_id');
    }

    private function submittedBody(): ?string
    {
        if ($this->status !== ContentStatus::RevisionRequested) {
            return $this->body;
        }

        return $this->transitions()
            ->where('to_status', ContentStatus::InReview->value)
            ->value('body_snapshot');
    }
}
