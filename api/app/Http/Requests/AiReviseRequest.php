<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AiReviseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:20000'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
