<?php

namespace App\Http\Requests;

use App\Enums\ContentType;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Status is intentionally absent: it only changes through the transitions endpoint. */
class UpdateContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('content'));
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'type' => ['sometimes', 'required', Rule::enum(ContentType::class)],
            'customer_id' => ['sometimes', 'required', 'integer', Rule::exists('customers', 'id')],
            'assignee_id' => ['sometimes', 'required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::AccountManager->value)],
            'due_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'brief' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'body' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'tone' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
