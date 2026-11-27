<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/** Create (POST) or update (PATCH) a team member. Password is optional on update. */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAccountManager();
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $required = $creating ? 'required' : 'sometimes';
        /** @var User|null $target */
        $target = $this->route('user');

        return [
            'name' => [$required, 'string', 'max:150'],
            'email' => [$required, 'email', 'max:150', Rule::unique('users', 'email')->ignore($target?->id)],
            'role' => [$required, Rule::enum(UserRole::class)],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'avatar_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'password' => [$creating ? 'required' : 'sometimes', 'string', Password::min(8)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            /** @var User|null $target */
            $target = $this->route('user');
            $role = $this->input('role', $target?->role?->value);

            if ($role === UserRole::Client->value && ! $this->input('customer_id', $target?->customer_id)) {
                $validator->errors()->add('customer_id', 'Onay yetkilisi için müşteri seçilmeli.');
            }

            if (! $target || $role === $target->role->value) {
                return;
            }

            if ($target->is($this->user())) {
                $validator->errors()->add('role', 'Kendi rolünüzü değiştiremezsiniz.');
            } elseif ($target->isAccountManager() && ($target->assignedContents()->withoutGlobalScopes()->exists() || $target->managedCustomers()->exists())) {
                $validator->errors()->add('role', 'Müşterisi veya atanmış içeriği olan hesap yöneticisinin rolü değiştirilemez.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        $data = $this->validated();

        if (($data['role'] ?? null) === UserRole::AccountManager->value) {
            $data['customer_id'] = null;
        }

        return $data;
    }
}
