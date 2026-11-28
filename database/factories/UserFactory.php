<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => UserRole::Developer,
            'title' => fake()->jobTitle(),
            'avatar_color' => fake()->randomElement(['slate', 'emerald', 'sky', 'violet', 'amber', 'rose']),
            'is_dummy' => false,
            'is_active' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
            'is_dummy' => false,
        ]);
    }

    public function projectManager(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::ProjectManager,
        ]);
    }

    public function qa(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Qa,
        ]);
    }

    public function viewer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Viewer,
        ]);
    }

    public function dummy(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_dummy' => true,
            'password' => Hash::make(Str::random(32)),
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
