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
            'purpose' => ['sometimes', Rule::in(['image_prompt'])],
            'body' => ['nullable', 'string', 'max:20000'],
            'note' => ['nullable', 'string', 'max:20000'],
            'brief' => [$this->input('purpose') === 'image_prompt' ? 'required_without:body' : 'required', 'nullable', 'string', 'max:4000'],
            'tone' => ['nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function toDraftRequest(): DraftRequest
    {
        return new DraftRequest(
            type: ContentType::from($this->validated('type')),
            brief: (string) $this->validated('brief'),
            tone: $this->validated('tone'),
            title: $this->validated('title'),
            imagePrompt: $this->validated('purpose') === 'image_prompt',
            body: $this->validated('body'),
            note: $this->validated('note'),
        );
    }
}
