<?php

namespace Database\Factories;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->catchPhrase();

        return [
            'name' => $name,
            'key' => strtoupper(Str::substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 4)).fake()->unique()->numberBetween(10, 99),
            'description' => fake()->paragraph(),
            'start_date' => now()->subMonth()->toDateString(),
            'target_date' => now()->addMonths(3)->toDateString(),
            'status' => ProjectStatus::Active,
            'owner_id' => User::factory(),
            'created_by' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Project $project): void {
            if ($project->created_by === null) {
                $project->forceFill(['created_by' => $project->owner_id])->save();
            }

            $project->projectMembers()->firstOrCreate(
                ['user_id' => $project->owner_id],
                ['role' => ProjectRole::Manager, 'joined_at' => now()],
            );
        });
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Archived,
            'archived_at' => now(),
        ]);
    }
}
