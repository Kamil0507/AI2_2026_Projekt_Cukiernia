<?php

declare(strict_types=1);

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
    protected $model = User::class;

    /**
     * Haslo hashujemy raz na caly seeding - bcrypt z 12 rundami policzony
     * dla kazdego z dwustu kont wydluzylby start kontenera o minuty.
     */
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'surname' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('haslo1234'),
            'phone' => fake()->numerify('5########'),
            'role' => UserRole::Customer,
            'is_active' => true,
            'loyalty_points' => fake()->numberBetween(0, 400),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Admin]);
    }

    public function staff(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Staff]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    /** Konto z wlaczonym drugim skladnikiem logowania. */
    public function withTotp(): static
    {
        return $this->state(fn (): array => [
            'totp_secret' => Str::random(32),
            'totp_enabled' => true,
            'totp_confirmed_at' => now(),
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (): array => ['email_verified_at' => null]);
    }
}
