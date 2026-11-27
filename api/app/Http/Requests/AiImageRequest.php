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
            'title' => ['required_without_all:body,brief,prompt', 'nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:20000'],
            'brief' => ['nullable', 'string', 'max:4000'],
            'tone' => ['nullable', 'string', 'max:100'],
            // The scene prompt from the "Görsel promptu" box, used as is when given.
            'prompt' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
