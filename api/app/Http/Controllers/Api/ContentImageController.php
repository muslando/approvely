<?php

namespace App\Http\Controllers\Api;

use App\Domain\Approval\ContentImages;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ContentResource;
use App\Models\Content;
use App\Models\ContentImage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ContentImageController extends Controller
{
    /**
     * Image bytes. Rows never change, so the browser may cache them for good.
     * Clients only get images that went out for review, never one from a revision in progress.
     */
    public function show(Request $request, Content $content, int $image): Response
    {
        Gate::authorize('view', $content);

        $query = ContentImage::query()->whereKey($image)->where('content_id', $content->id);
        if ($request->user()->isClient()) {
            $query->whereIn('id', $content->transitions()->reorder()
                ->where('to_status', ContentStatus::InReview->value)
                ->whereNotNull('image_id')
                ->select('image_id'));
        }
        $row = $query->firstOrFail();

        return response($row->bytes(), 200, [
            'Content-Type' => $row->mime,
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }

    public function destroy(Content $content, ContentImages $images): ContentResource
    {
        Gate::authorize('update', $content);
        $images->detach($content);

        return (new ContentResource($content->refresh()->loadMissing(['customer', 'assignee'])))->detailed();
    }
}
