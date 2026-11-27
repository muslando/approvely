<?php

namespace App\Http\Controllers\Api;

use App\Enums\ContentType;
use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Content;
use App\Models\ContentImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Gallery of AI images: one item per content that has an image, newest image first.
 * The AM sees each content's current image; a client sees only what went out for review.
 */
class MediaController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $isClient = $request->user()->isClient();

        $query = Content::query()->with('customer');
        if ($isClient) {
            $query->withSubmittedImage()->where(Content::submittedImageQuery(), '<>', null)->orderByDesc('submitted_image_id');
        } else {
            $query->whereNotNull('image_id')->orderByDesc('image_id');
        }

        if (! $isClient && $request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }
        if ($type = $request->string('type')->trim()->toString()) {
            $query->whereIn('type', array_values(array_intersect(explode(',', $type), ContentType::values())));
        }
        if ($q = $request->string('q')->trim()->toString()) {
            $query->where('title', 'ilike', '%'.addcslashes($q, '%_\\').'%');
        }

        $perPage = min(max($request->integer('per_page', 24), 1), 100);
        $page = $query->paginate($perPage)->withQueryString();

        // Image metadata in one query; `data` (the bytes) is never selected here.
        $imageId = fn (Content $content) => $isClient ? $content->submitted_image_id : $content->image_id;
        $images = ContentImage::query()
            ->whereIn('id', $page->getCollection()->map($imageId))
            ->get(['id', 'prompt', 'created_at'])
            ->keyBy('id');
        $page->getCollection()->each(fn (Content $content) => $content->setRelation('visibleImage', $images->get($imageId($content))));

        return MediaResource::collection($page);
    }
}
