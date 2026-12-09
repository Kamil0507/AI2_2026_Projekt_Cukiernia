<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LoyaltyTransactionType;
use App\Models\LoyaltyTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoyaltyTransaction>
 */
class LoyaltyTransactionFactory extends Factory
{
    protected $model = LoyaltyTransaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'order_id' => null,
            'points' => fake()->numberBetween(1, 50),
            'type' => LoyaltyTransactionType::Earn,
            'description' => 'Naliczenie za zamowienie',
        ];
    }

    public function spend(int $points): static
    {
        return $this->state(fn (): array => [
            // Wydanie punktow zapisujemy jako wartosc ujemna, zeby saldo
            // bylo zwykla suma kolumny.
            'points' => -abs($points),
            'type' => LoyaltyTransactionType::Spend,
            'description' => 'Rabat z punktow',
        ]);
    }
}
