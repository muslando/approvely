<?php

namespace App\Http\Controllers\Api;

use App\Domain\Dashboard\PeriodMetrics;
use App\Enums\ContentStatus as S;
use App\Http\Controllers\Controller;
use App\Http\Resources\ContentResource;
use App\Http\Resources\TransitionResource;
use App\Models\Content;
use App\Models\ContentTransition;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json($user->isClient()
            ? $this->forClient($user)
            : $this->forAccountManager(
                $user,
                $request->input('scope') === 'all' ? 'all' : 'mine',
                in_array($request->input('period'), PeriodMetrics::PERIODS, true) ? $request->input('period') : 'week',
                $request->filled('customer_id') ? $request->integer('customer_id') : null,
            ));
    }

    private function forAccountManager(User $user, string $scope, string $period, ?int $customerId): array
    {
        $base = fn (): Builder => Content::query()
            ->when($scope === 'mine', fn (Builder $q) => $q->where('assignee_id', $user->id))
            ->when($customerId, fn (Builder $q) => $q->where('customer_id', $customerId));

        $today = Content::today();
        $open = fn (): Builder => $base()->where('status', '<>', S::Published->value);

        $kpis = [
            'in_review' => $base()->where('status', S::InReview->value)->count(),
            'overdue' => $base()->overdue()->count(),
            'revision_requested' => $base()->where('status', S::RevisionRequested->value)->count(),
            'due_this_week' => $open()->whereBetween('due_date', [$today, now(Content::TIMEZONE)->addDays(6)->toDateString()])->count(),
        ];

        $urgent = $open()
            ->where('due_date', '<=', now(Content::TIMEZONE)->addDays(2)->toDateString())
            ->with(['customer', 'assignee'])
            ->orderBy('due_date')->orderBy('id')
            ->limit(10)->get();

        // One grouped query for the per-customer status table.
        $rows = $base()
            ->select('customer_id', 'status', DB::raw('count(*) as total'),
                DB::raw("sum(case when due_date < '{$today}' and status <> 'published' then 1 else 0 end) as late"))
            ->groupBy('customer_id', 'status')
            ->get()
            ->groupBy('customer_id');

        $customers = Customer::query()->whereIn('id', $rows->keys())->orderBy('name')->get(['id', 'name']);

        $byCustomer = $customers->map(function (Customer $customer) use ($rows) {
            $counts = array_fill_keys(S::values(), 0);
            $late = 0;
            foreach ($rows[$customer->id] as $row) {
                $counts[$row->getRawOriginal('status')] = (int) $row->total;
                $late += (int) $row->late;
            }

            return ['customer' => ['id' => $customer->id, 'name' => $customer->name], 'counts' => $counts, 'overdue' => $late];
        })->values();

        $metrics = new PeriodMetrics($base(), PeriodMetrics::start($period, now()));

        // Open contents per day of the current (Istanbul) week, Monday → Sunday.
        $monday = PeriodMetrics::start('week', now());
        $dueCounts = $open()
            ->whereBetween('due_date', [$monday->toDateString(), $monday->addDays(6)->toDateString()])
            ->select('due_date', DB::raw('count(*) as total'))->groupBy('due_date')->get()
            ->mapWithKeys(fn ($row) => [$row->due_date->toDateString() => (int) $row->total]);
        $dueByDay = collect(range(0, 6))->map(fn (int $i) => [
            'date' => $d = $monday->addDays($i)->toDateString(),
            'count' => $dueCounts[$d] ?? 0,
        ])->all();

        return [
            'role' => 'account_manager',
            'scope' => $scope,
            'period' => $period,
            'customer_id' => $customerId,
            'avg_approval_days' => $metrics->avgApprovalDays(),
            'first_round_rate' => $metrics->firstRoundRate(),
            'review_aging' => $this->reviewAging($base()),
            'due_by_day' => $dueByDay,
            'kpis' => $kpis,
            'urgent' => ContentResource::collection($urgent)->resolve(),
            'by_customer' => $byCustomer,
        ];
    }

    /**
     * Contents currently in review, bucketed by days since their last submission
     * (0–1, 2–3, 4–6, 7+), plus the longest-waiting one.
     *
     * @param  Builder<Content>  $contents
     */
    private function reviewAging(Builder $contents): array
    {
        $waiting = $contents->where('status', S::InReview->value)
            ->addSelect(['submitted_at' => ContentTransition::query()->select('created_at')
                ->whereColumn('content_id', 'contents.id')
                ->where('to_status', S::InReview->value)
                ->latest('created_at')->latest('id')->limit(1)])
            ->with('customer')
            ->get()
            ->map(fn (Content $c) => [
                'content' => $c,
                'days' => (int) floor(now()->diffInSeconds($c->submitted_at ?? $c->updated_at, true) / 86400),
            ])
            ->sortByDesc('days')->values();

        $buckets = [0, 0, 0, 0];
        foreach ($waiting as $w) {
            $buckets[match (true) {
                $w['days'] <= 1 => 0, $w['days'] <= 3 => 1, $w['days'] <= 6 => 2, default => 3
            }]++;
        }

        $oldest = $waiting->first();

        return [
            'buckets' => $buckets,
            'oldest' => $oldest ? [
                'id' => $oldest['content']->id,
                'title' => $oldest['content']->title,
                'customer' => $oldest['content']->customer?->name,
                'days' => $oldest['days'],
            ] : null,
        ];
    }

    private function forClient(User $user): array
    {
        // ClientVisibleScope already limits to own customer and hides drafts.
        $counts = Content::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')
            ->pluck('total', 'status');

        $awaiting = Content::query()->where('status', S::InReview->value)
            ->with(['customer', 'assignee'])->orderBy('due_date')->get();

        $recent = ContentTransition::query()
            ->whereIn('content_id', Content::query()->select('id'))
            ->whereNotNull('from_status')
            ->with(['user', 'content'])
            ->latest('created_at')->latest('id')
            ->limit(10)->get();

        return [
            'role' => 'client',
            'kpis' => [
                'in_review' => (int) ($counts[S::InReview->value] ?? 0),
                'revision_requested' => (int) ($counts[S::RevisionRequested->value] ?? 0),
                'approved' => (int) ($counts[S::Approved->value] ?? 0),
                'published' => (int) ($counts[S::Published->value] ?? 0),
            ],
            'awaiting' => ContentResource::collection($awaiting)->resolve(),
            'recent_transitions' => TransitionResource::collection($recent)->resolve(),
        ];
    }
}
