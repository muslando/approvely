<?php

namespace App\Http\Controllers\Api;

use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\TransitionRequest;
use App\Http\Resources\ContentResource;
use App\Models\Content;
use Illuminate\Support\Facades\Gate;

class TransitionController extends Controller
{
    public function store(TransitionRequest $request, Content $content, TransitionService $service): ContentResource
    {
        Gate::authorize('view', $content);

        $updated = $service->apply(
            $content,
            ContentStatus::from($request->validated('to')),
            $request->user(),
            $request->validated('note'),
        );

        return (new ContentResource($updated->load(['customer', 'assignee'])))->detailed();
    }
}
