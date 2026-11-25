<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAccountManager();
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:150'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'account_manager_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::AccountManager->value)],
        ];
    }
}
