<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Testa lietotāju ģenerators (izmanto testos).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Parole!123'),
            'remember_token' => Str::random(10),
        ];
    }

    /** Administratora konts. */
    public function admin(): static
    {
        return $this->state(fn () => ['is_admin' => true]);
    }
}
