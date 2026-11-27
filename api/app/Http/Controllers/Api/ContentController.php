<?php

namespace App\Http\Controllers\Api;

use App\Domain\Ai\ImageData;
use App\Domain\Approval\ContentImages;
use App\Domain\Approval\Exceptions\ContentLockedException;
use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus;
use App\Enums\ContentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContentRequest;
use App\Http\Requests\UpdateContentRequest;
use App\Http\Resources\ContentResource;
use App\Models\Content;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ContentController extends Controller
{
    public function __construct(private readonly TransitionService $transitions) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Content::query()->with(['customer', 'assignee', 'latestRevision'])
            ->when($request->user()->isClient(), fn ($q) => $q->withSubmittedImage());

        if ($status = $request->string('status')->trim()->toString()) {
            $statuses = array_values(array_intersect(explode(',', $status), ContentStatus::values()));
            $query->whereIn('status', $statuses);
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }
        if ($assignee = $request->input('assignee')) {
            $query->where('assignee_id', $assignee === 'me' ? $request->user()->id : (int) $assignee);
        }
        if ($type = $request->string('type')->trim()->toString()) {
            $query->whereIn('type', array_values(array_intersect(explode(',', $type), ContentType::values())));
        }
        // "Whose move is it" for the AM: mine = next step is mine, waiting = with the client.
        $turn = $request->input('turn');
        if (! $request->user()->isClient() && in_array($turn, ['mine', 'waiting'], true)) {
            $query->where('assignee_id', $request->user()->id)->whereIn('status', $turn === 'mine'
                ? [ContentStatus::Draft->value, ContentStatus::RevisionRequested->value, ContentStatus::Approved->value]
                : [ContentStatus::InReview->value]);
        }
        foreach (['due_from' => '>=', 'due_to' => '<='] as $param => $op) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->input($param));
            if ($date && $date->format('Y-m-d') === $request->input($param)) {
                $query->where('due_date', $op, $date->format('Y-m-d'));
            }
        }
        if ($request->boolean('overdue')) {
            $query->overdue();
        }
        if ($q = $request->string('q')->trim()->toString()) {
            $query->where('title', 'ilike', '%'.addcslashes($q, '%_\\').'%');
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        return ContentResource::collection(
            $query->orderBy('due_date')->orderBy('id')->paginate($perPage)->withQueryString()
        );
    }

    public function store(StoreContentRequest $request, ContentImages $images): JsonResponse
    {
        Gate::authorize('create', Content::class);

        $content = DB::transaction(function () use ($request, $images) {
            $content = Content::create($request->safe()->except(['image', 'image_prompt']));
            if ($image = $request->validated('image')) {
                $images->attach($content, ImageData::fromDataUrl($image), $request->validated('image_prompt'));
            }
            $this->transitions->recordCreation($content->refresh(), $request->user());

            return $content;
        });

        return $this->detail($content->refresh())->response()->setStatusCode(201);
    }

    public function show(Content $content): ContentResource
    {
        Gate::authorize('view', $content);

        return $this->detail($content);
    }

    public function update(UpdateContentRequest $request, Content $content): ContentResource
    {
        Gate::authorize('update', $content);

        DB::transaction(function () use ($request, $content) {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            if (! $locked->status->isEditable()) {
                throw new ContentLockedException($locked->status);
            }
            $locked->update($request->validated());
        });

        return $this->detail($content->refresh());
    }

    public function destroy(Content $content): Response
    {
        Gate::authorize('delete', $content);

        DB::transaction(function () use ($content) {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            if ($locked->status !== ContentStatus::Draft) {
                throw new ContentLockedException($locked->status);
            }

            $locked->delete();
        });

        return response()->noContent();
    }

    private function detail(Content $content): ContentResource
    {
        return (new ContentResource($content->loadMissing(['customer', 'assignee'])))->detailed();
    }
}
