<?php

namespace App\Http\Requests;

use App\Enums\ContentType;
use App\Enums\UserRole;
use App\Models\Content;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Content::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::enum(ContentType::class)],
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'assignee_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::AccountManager->value)],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'brief' => ['nullable', 'string', 'max:4000'],
            'body' => ['nullable', 'string', 'max:20000'],
            'tone' => ['nullable', 'string', 'max:100'],
        ];
    }
}
