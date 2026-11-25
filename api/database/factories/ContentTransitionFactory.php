<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\ContentTransition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentTransition>
 */
class ContentTransitionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'content_id' => Content::factory(),
            'from_status' => null,
            'to_status' => ContentStatus::Draft,
            'user_id' => User::factory()->accountManager(),
            'note' => null,
            'body_snapshot' => null,
            'version' => 0,
        ];
    }
}
