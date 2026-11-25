<?php

namespace App\Http\Requests;

use App\Domain\Ai\DraftRequest;
use App\Enums\ContentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiDraftRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ContentType::class)],
            'brief' => ['required', 'string', 'max:4000'],
            'tone' => ['nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function toDraftRequest(): DraftRequest
    {
        return new DraftRequest(
            type: ContentType::from($this->validated('type')),
            brief: $this->validated('brief'),
            tone: $this->validated('tone'),
            title: $this->validated('title'),
        );
    }
}
