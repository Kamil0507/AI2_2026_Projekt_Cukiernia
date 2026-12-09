<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PickupPoint;
use App\Models\PickupSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PickupSlot>
 */
class PickupSlotFactory extends Factory
{
    protected $model = PickupSlot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hour = fake()->numberBetween(8, 17);

        return [
            'pickup_point_id' => PickupPoint::factory(),
            'slot_date' => now()->addDays(fake()->numberBetween(1, 14))->toDateString(),
            'start_time' => sprintf('%02d:00', $hour),
            'end_time' => sprintf('%02d:30', $hour),
            'capacity' => 4,
            'reserved_count' => 0,
        ];
    }

    public function full(): static
    {
        return $this->state(fn (array $attributes): array => [
            'reserved_count' => $attributes['capacity'] ?? 4,
        ]);
    }
}
