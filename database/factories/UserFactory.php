<?php

namespace Database\Factories;

use App\Domain\Enums\UserRole;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password123'),
            'role' => UserRole::Employee,
            'google_id' => null,
            'avatar' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Admin,
        ]);
    }

    public function employee(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Employee,
        ]);
    }

    public function oauthOnly(string $googleId = 'google-12345'): static
    {
        return $this->state(fn (): array => [
            'password' => null,
            'google_id' => $googleId,
            'avatar' => 'https://example.com/avatar.png',
        ]);
    }
}
