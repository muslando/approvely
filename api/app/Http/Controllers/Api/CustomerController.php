<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Customer::class);

        return CustomerResource::collection(
            Customer::query()->with(['accountManager', 'approvers'])->withCount('contents')->orderBy('name')->get()
        );
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        Gate::authorize('create', Customer::class);

        $customer = Customer::create($request->validated());

        return (new CustomerResource($customer->load(['accountManager', 'approvers'])->loadCount('contents')))
            ->response()->setStatusCode(201);
    }

    public function update(StoreCustomerRequest $request, Customer $customer): CustomerResource
    {
        Gate::authorize('update', $customer);

        $customer->update($request->validated());

        return new CustomerResource($customer->load(['accountManager', 'approvers'])->loadCount('contents'));
    }

    public function destroy(Customer $customer): Response|JsonResponse
    {
        Gate::authorize('delete', $customer);

        if ($customer->contents()->withoutGlobalScopes()->exists() || $customer->approvers()->exists()) {
            return response()->json([
                'message' => 'İçeriği veya yetkilisi olan müşteri silinemez.',
                'code' => 'customer_has_contents',
            ], 422);
        }

        $customer->delete();

        return response()->noContent();
    }

    /** Assignee / account manager pickers. */
    public function accountManagers(): JsonResponse
    {
        Gate::authorize('viewAny', Customer::class);

        return response()->json(
            User::query()->where('role', UserRole::AccountManager)->orderBy('name')->get(['id', 'name', 'avatar_url'])
        );
    }
}
