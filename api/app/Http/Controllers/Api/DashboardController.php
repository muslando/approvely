<?php

namespace App\Http\Controllers\Api;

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
            : $this->forAccountManager($user, $request->input('scope') === 'all' ? 'all' : 'mine'));
    }

    private function forAccountManager(User $user, string $scope): array
    {
        $base = fn (): Builder => Content::query()
            ->when($scope === 'mine', fn (Builder $q) => $q->where('assignee_id', $user->id));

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

        return [
            'role' => 'account_manager',
            'scope' => $scope,
            'kpis' => $kpis,
            'urgent' => ContentResource::collection($urgent)->resolve(),
            'by_customer' => $byCustomer,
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
