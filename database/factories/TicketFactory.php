<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'sprint_id' => null,
            'parent_id' => null,
            'number' => fake()->unique()->numberBetween(1, 900000),
            'key' => 'TKT-'.strtoupper(Str::random(8)),
            'title' => fake()->sentence(6),
            'description' => fake()->paragraphs(2, true),
            'type' => TicketType::Task,
            'priority' => fake()->randomElement(TicketPriority::cases()),
            'status' => TicketStatus::Todo,
            'assignee_id' => null,
            'reporter_id' => User::factory(),
            'due_date' => now()->addWeeks(2)->toDateString(),
            'estimate' => fake()->randomFloat(2, 1, 13),
            'acceptance_criteria' => [],
            'metadata' => [],
        ];
    }

    public function bug(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => TicketType::Bug,
            'actual_behavior' => fake()->sentence(),
            'expected_behavior' => fake()->sentence(),
            'steps_to_reproduce' => "1. Open the page\n2. Click the button\n3. Observe the error",
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TicketStatus::Closed,
            'closed_at' => now(),
        ]);
    }
}
