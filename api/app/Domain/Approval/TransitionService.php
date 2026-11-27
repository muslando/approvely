<?php

namespace App\Domain\Approval;

use App\Domain\Approval\Exceptions\BodyRequiredException;
use App\Domain\Approval\Exceptions\InvalidTransitionException;
use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\ContentTransition;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class TransitionService
{
    /**
     * Move content to a new status. The row is locked and re-read inside the
     * transaction, so concurrent or stale requests see the current status.
     *
     * @throws InvalidTransitionException|AuthorizationException|BodyRequiredException
     */
    public function apply(Content $content, ContentStatus $to, User $user, ?string $note = null): Content
    {
        return DB::transaction(function () use ($content, $to, $user, $note) {
            /** @var Content $locked */
            $locked = Content::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($content->id);

            $rule = TransitionRules::find($locked->status, $to)
                ?? throw new InvalidTransitionException($locked->status, $to);

            if (! TransitionRules::permits($rule, $locked, $user)) {
                throw new AuthorizationException('Bu işlem için yetkiniz yok.');
            }

            if ($rule->requiresBody && trim((string) $locked->body) === '') {
                throw new BodyRequiredException;
            }

            $from = $locked->status;
            $locked->status = $to;
            if ($rule->bumpsVersion) {
                $locked->version++;
            }
            if ($to === ContentStatus::Published) {
                $locked->published_at = now();
            }
            $locked->save();

            $this->record($locked, $from, $to, $user, $note);

            return $locked;
        });
    }

    public function recordCreation(Content $content, User $user): void
    {
        $this->record($content, null, ContentStatus::Draft, $user, null);
    }

    private function record(Content $content, ?ContentStatus $from, ContentStatus $to, User $user, ?string $note): void
    {
        $note = $note !== null && trim($note) !== '' ? trim($note) : null;

        ContentTransition::create([
            'content_id' => $content->id,
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $user->id,
            'note' => $note,
            'body_snapshot' => $content->body,
            'image_id' => $content->image_id,
            'version' => $content->version,
        ]);
    }
}
