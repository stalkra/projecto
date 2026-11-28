<?php

namespace Database\Factories;

use App\Enums\ApiScope;
use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApiKey>
 */
class ApiKeyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'prefix' => 'pk_'.Str::lower(Str::random(8)),
            'key_hash' => hash('sha256', Str::random(48)),
            'scopes' => ApiScope::values(),
            'project_id' => null,
            'created_by' => User::factory(),
            'expires_at' => null,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'revoked_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subDay(),
        ]);
    }
}
