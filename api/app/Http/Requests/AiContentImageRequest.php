<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Editor's current values; anything missing falls back to the saved content. */
class AiContentImageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:20000'],
            'brief' => ['nullable', 'string', 'max:4000'],
            'tone' => ['nullable', 'string', 'max:100'],
            'prompt' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
