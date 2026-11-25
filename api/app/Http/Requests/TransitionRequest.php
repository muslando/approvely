<?php

namespace App\Http\Requests;

use App\Enums\ContentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'to' => ['required', Rule::enum(ContentStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
