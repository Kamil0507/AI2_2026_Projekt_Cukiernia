<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DailyCapacity;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyCapacity>
 */
class DailyCapacityFactory extends Factory
{
    protected $model = DailyCapacity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'capacity_date' => now()->addDays(fake()->numberBetween(0, 20))->toDateString(),
            'max_quantity' => fake()->numberBetween(5, 60),
            'reserved_quantity' => 0,
        ];
    }

    /** Limit zbiorczy calej cukierni na dany dzien. */
    public function global(): static
    {
        return $this->state(fn (): array => [
            'product_id' => null,
            'max_quantity' => 80,
        ]);
    }

    public function exhausted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'reserved_quantity' => $attributes['max_quantity'] ?? 10,
        ]);
    }
}
