<?php

namespace App\Http\Resources;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Customer */
class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'contact_email' => $this->contact_email,
            'account_manager' => $this->whenLoaded('accountManager', fn () => $this->accountManager
                ? ['id' => $this->accountManager->id, 'name' => $this->accountManager->name]
                : null),
            'approvers' => $this->whenLoaded('approvers', fn () => $this->approvers
                ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])->values()),
            'contents_count' => $this->whenCounted('contents'),
        ];
    }
}
