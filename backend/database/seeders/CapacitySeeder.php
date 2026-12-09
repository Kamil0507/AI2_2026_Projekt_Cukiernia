<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Models\DailyCapacity;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Limity dziennej produkcji - odpowiednik stanu magazynowego.
 *
 * Limit zbiorczy obowiazuje cala cukiernie, limity produktowe dotycza
 * wyrobow pracochlonnych. Dla paczkow limitu nie ustawiamy: wypiek
 * poranny ogranicza tylko limit zbiorczy.
 */
class CapacitySeeder extends Seeder
{
    private const DAYS_AHEAD = 30;

    public function run(): void
    {
        $now = now();
        $today = CarbonImmutable::today();
        $rows = [];

        // Wyroby wariantowe to torty - najbardziej pracochlonne i jedyne,
        // dla ktorych limit dzienny realnie blokuje sprzedaz.
        $limited = Product::query()
            ->where('type', ProductType::Variable->value)
            ->pluck('id');

        for ($day = 0; $day <= self::DAYS_AHEAD; $day++) {
            $date = $today->addDays($day)->format('Y-m-d');

            $rows[] = [
                'product_id' => null,
                'capacity_date' => $date,
                'max_quantity' => 80,
                'reserved_quantity' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            foreach ($limited as $productId) {
                $rows[] = [
                    'product_id' => $productId,
                    'capacity_date' => $date,
                    // W weekend zaplecze piecze wiecej tortow.
                    'max_quantity' => CarbonImmutable::parse($date)->isWeekend() ? 8 : 5,
                    'reserved_quantity' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DailyCapacity::query()->insert($chunk);
        }

        $this->command?->info(sprintf('  Limity produkcji: %d wpisow', DailyCapacity::query()->count()));
    }
}
