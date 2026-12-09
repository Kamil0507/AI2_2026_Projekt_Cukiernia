<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PickupPoint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PickupPoint>
 */
class PickupPointFactory extends Factory
{
    protected $model = PickupPoint::class;

    /**
     * Godziny otwarcia per dzien tygodnia (1 = poniedzialek).
     * Generator slotow nie tworzy terminow poza tymi zakresami.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Cukiernia '.fake()->unique()->city(),
            'street' => fake()->streetAddress(),
            'city' => fake()->city(),
            'postal_code' => fake()->postcode(),
            'phone' => fake()->numerify('5########'),
            'latitude' => fake()->latitude(49, 54),
            'longitude' => fake()->longitude(14, 23),
            'opening_hours' => [
                '1' => ['08:00', '18:00'],
                '2' => ['08:00', '18:00'],
                '3' => ['08:00', '18:00'],
                '4' => ['08:00', '18:00'],
                '5' => ['08:00', '19:00'],
                '6' => ['09:00', '15:00'],
                '7' => null, // niedziela nieczynne
            ],
            'is_active' => true,
        ];
    }
}
