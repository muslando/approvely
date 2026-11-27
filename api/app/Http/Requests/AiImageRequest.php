<?php

namespace App\Http\Requests;

use App\Enums\ContentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiImageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ContentType::class)],
            'title' => ['required_without:body', 'nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:20000'],
        ];
    }
}
