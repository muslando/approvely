<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransitionResource;
use App\Models\Content;
use App\Models\ContentTransition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Workflow activity feed (status changes, newest first).
 * Visibility follows Content: clients only see their own customer's non-draft
 * contents via ClientVisibleScope; creation events (from = null) are left out.
 */
class ActivityController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $limit = min(max((int) $request->integer('limit', 30), 1), 100);
        $user = $request->user();

        $contents = Content::query()
            ->when(! $user->isClient() && $request->input('scope') === 'mine',
                fn ($q) => $q->where('assignee_id', $user->id))
            ->select('id');

        $items = ContentTransition::query()
            ->whereIn('content_id', $contents)
            ->whereNotNull('from_status')
            ->with(['user', 'content'])
            ->latest('created_at')->latest('id')
            ->limit($limit)
            ->get();

        return TransitionResource::collection($items);
    }
}
