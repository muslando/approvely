<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    /** Team directory: account managers first, then client approvers, alphabetical within each. */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        return UserResource::collection(
            User::query()
                ->with('customer')
                ->withCount('assignedContents')
                ->orderBy('role')
                ->orderBy('name')
                ->get()
        );
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $user = User::create($request->payload());

        return (new UserResource($user->load('customer')->loadCount('assignedContents')))
            ->response()->setStatusCode(201);
    }

    /** Edits profile, role/customer and (optionally) password. */
    public function update(StoreUserRequest $request, User $user): UserResource
    {
        Gate::authorize('update', $user);

        $user->update($request->payload());

        return new UserResource($user->load('customer')->loadCount('assignedContents'));
    }
}
