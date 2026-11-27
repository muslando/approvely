<?php

namespace App\Http\Requests;

use App\Domain\Ai\ImageData;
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
            // Image generated in the compose form before the content existed (data URL).
            'image' => ['nullable', 'string', 'max:'.(int) ceil(ImageData::MAX_BYTES * 4 / 3 + 64), function (string $attribute, mixed $value, \Closure $fail) {
                try {
                    ImageData::fromDataUrl($value);
                } catch (\InvalidArgumentException $e) {
                    $fail($e->getMessage());
                }
            }],
            'image_prompt' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
