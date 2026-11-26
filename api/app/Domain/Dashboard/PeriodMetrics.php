<?php

namespace App\Domain\Dashboard;

use App\Enums\ContentStatus as S;
use App\Models\Content;
use App\Models\ContentTransition;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Approval-speed metrics for a dashboard period. All counts are distinct contents;
 * approval time runs from the last submission before each approval.
 */
class PeriodMetrics
{
    public const PERIODS = ['week', 'month', 'quarter'];

    /** @param  Builder<Content>  $contents */
    public function __construct(private readonly Builder $contents, private readonly CarbonImmutable $from) {}

    public static function start(string $period, CarbonInterface $now): CarbonImmutable
    {
        $local = CarbonImmutable::instance($now)->setTimezone(Content::TIMEZONE);

        return match ($period) {
            'month' => $local->startOfMonth(),
            'quarter' => $local->startOfQuarter(),
            default => $local->startOfWeek(CarbonInterface::MONDAY),
        };
    }

    public function avgApprovalDays(): ?float
    {
        $durations = $this->approvals()->map(function (ContentTransition $approval) {
            $submitted = ContentTransition::query()
                ->where('content_id', $approval->content_id)
                ->where('to_status', S::InReview->value)
                ->where('created_at', '<=', $approval->created_at)
                ->latest('created_at')->latest('id')
                ->value('created_at');

            return $submitted ? $approval->created_at->diffInSeconds($submitted, true) / 86400 : null;
        })->filter(fn ($d) => $d !== null);

        return $durations->isEmpty() ? null : round($durations->avg(), 1);
    }

    public function firstRoundRate(): ?int
    {
        $approved = $this->approvals()->pluck('content_id')->unique();
        if ($approved->isEmpty()) {
            return null;
        }

        $revised = ContentTransition::query()
            ->whereIn('content_id', $approved)
            ->where('to_status', S::RevisionRequested->value)
            ->distinct()->pluck('content_id');

        return (int) round(100 * ($approved->count() - $revised->count()) / $approved->count());
    }

    /** @return array{created:int, submitted:int, approved:int, published:int} */
    public function funnel(): array
    {
        return [
            'created' => (clone $this->contents)->where('created_at', '>=', $this->from)->count(),
            'submitted' => $this->distinctReached(S::InReview),
            'approved' => $this->distinctReached(S::Approved),
            'published' => $this->distinctReached(S::Published),
        ];
    }

    /** @return Collection<int, ContentTransition> */
    private function approvals(): Collection
    {
        return $this->transitions()->where('to_status', S::Approved->value)->get();
    }

    private function distinctReached(S $status): int
    {
        return $this->transitions()->where('to_status', $status->value)->distinct()->count('content_id');
    }

    /** @return Builder<ContentTransition> */
    private function transitions(): Builder
    {
        return ContentTransition::query()
            ->whereIn('content_id', (clone $this->contents)->select('id'))
            ->where('created_at', '>=', $this->from);
    }
}
