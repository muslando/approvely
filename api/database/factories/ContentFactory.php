<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Enums\ContentType;
use App\Models\Content;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Content>
 */
class ContentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'title' => fake()->sentence(4),
            'type' => fake()->randomElement(ContentType::cases()),
            'brief' => fake()->paragraph(),
            'body' => fake()->paragraphs(2, true),
            'tone' => null,
            'status' => ContentStatus::Draft,
            'due_date' => now(Content::TIMEZONE)->addDays(7)->toDateString(),
            'assignee_id' => User::factory()->accountManager(),
            'version' => 0,
        ];
    }

    public function status(ContentStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'version' => $status === ContentStatus::Draft ? 0 : 1,
            'published_at' => $status === ContentStatus::Published ? now() : null,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => ['due_date' => now(Content::TIMEZONE)->subDays(2)->toDateString()]);
    }
}
