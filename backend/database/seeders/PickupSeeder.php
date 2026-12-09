<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\PickupPoint;
use App\Models\PickupSlot;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Punkty odbioru i terminarz okienek.
 *
 * Okienka powstaja tylko w godzinach otwarcia punktu, wiec w niedziele
 * nie ma czego rezerwowac. Ten sam algorytm uruchomi pozniej generator
 * terminow w panelu obslugi.
 */
class PickupSeeder extends Seeder
{
    private const DAYS_AHEAD = 30;

    private const SLOT_MINUTES = 30;

    public function run(): void
    {
        $points = collect([
            [
                'name' => 'Cukiernia Rynek',
                'street' => 'Rynek Staromiejski 12',
                'city' => 'Torun',
                'postal_code' => '87-100',
                'phone' => '566210001',
                'latitude' => 53.0103,
                'longitude' => 18.6045,
            ],
            [
                'name' => 'Cukiernia Bielany',
                'street' => 'Gagarina 104',
                'city' => 'Torun',
                'postal_code' => '87-100',
                'phone' => '566210002',
                'latitude' => 53.0195,
                'longitude' => 18.5705,
            ],
            [
                'name' => 'Cukiernia Rubinkowo',
                'street' => 'Dziewulskiego 2',
                'city' => 'Torun',
                'postal_code' => '87-100',
                'phone' => '566210003',
                'latitude' => 53.0188,
                'longitude' => 18.6512,
            ],
        ])->map(fn (array $attributes): PickupPoint => PickupPoint::factory()->create($attributes));

        $rows = [];
        $today = CarbonImmutable::today();
        $now = now();

        foreach ($points as $point) {
            for ($day = 0; $day <= self::DAYS_AHEAD; $day++) {
                $date = $today->addDays($day);
                $hours = $point->opening_hours[(string) $date->dayOfWeekIso] ?? null;

                if ($hours === null) {
                    continue;
                }

                [$opensAt, $closesAt] = $hours;

                $cursor = CarbonImmutable::parse($date->format('Y-m-d').' '.$opensAt);
                $closing = CarbonImmutable::parse($date->format('Y-m-d').' '.$closesAt);

                while ($cursor->addMinutes(self::SLOT_MINUTES)->lessThanOrEqualTo($closing)) {
                    $end = $cursor->addMinutes(self::SLOT_MINUTES);

                    $rows[] = [
                        'pickup_point_id' => $point->id,
                        'slot_date' => $date->format('Y-m-d'),
                        'start_time' => $cursor->format('H:i:s'),
                        'end_time' => $end->format('H:i:s'),
                        // Sobota jest najbardziej oblegana - wiecej rak przy ladzie.
                        'capacity' => $date->isSaturday() ? 6 : 4,
                        'reserved_count' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $cursor = $end;
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            PickupSlot::query()->insert($chunk);
        }

        $this->command?->info(sprintf(
            '  Odbior: %d punktow, %d terminow',
            $points->count(),
            PickupSlot::query()->count(),
        ));
    }
}
