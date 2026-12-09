<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Opinie o wyrobach.
 *
 * Recenzja powstaje wylacznie do odebranego zamowienia zawierajacego dany
 * wyrob - tak jak w aplikacji. Dzieki temu dane startowe nie lamia reguly,
 * ktorej pilnuje potem walidacja.
 */
class ReviewSeeder extends Seeder
{
    private const TARGET = 2000;

    public function run(): void
    {
        $candidates = Order::query()
            ->where('status', OrderStatus::PickedUp->value)
            ->with('items:id,order_id,product_id')
            ->get(['id', 'user_id']);

        $rows = [];
        $seen = [];
        $now = now();

        foreach ($candidates as $order) {
            foreach ($order->items as $item) {
                if ($item->product_id === null || count($rows) >= self::TARGET) {
                    continue;
                }

                // Nie kazdy klient pisze opinie, ale lista ma byc na tyle
                // dluga, zeby mialo sens stronicowanie i filtrowanie.
                if (! fake()->boolean(70)) {
                    continue;
                }

                $key = $item->product_id.'-'.$order->user_id.'-'.$order->id;

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                $status = fake()->randomElement([
                    ...array_fill(0, 85, ReviewStatus::Approved),
                    ...array_fill(0, 10, ReviewStatus::Pending),
                    ...array_fill(0, 5, ReviewStatus::Rejected),
                ]);

                $rows[] = [
                    'product_id' => $item->product_id,
                    'user_id' => $order->user_id,
                    'order_id' => $order->id,
                    'rating' => fake()->randomElement([5, 5, 5, 4, 4, 4, 3, 3, 2, 1]),
                    'title' => fake()->boolean(70) ? fake()->sentence(4) : null,
                    'content' => fake()->paragraph(),
                    'status' => $status->value,
                    'moderated_at' => $status === ReviewStatus::Pending ? null : $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            Review::query()->insert($chunk);
        }

        $this->refreshProductRatings();

        $this->command?->info(sprintf('  Opinie: %d', Review::query()->count()));
    }

    /**
     * Przeliczenie srednich ocen na produktach.
     *
     * Liczniki na produkcie sa po to, zeby lista katalogu nie agregowala
     * dwoch tysiecy opinii przy kazdym zapytaniu. Po masowym wstawieniu
     * trzeba je ustawic raz, zbiorczo.
     */
    private function refreshProductRatings(): void
    {
        DB::statement("
            UPDATE products
            SET avg_rating = COALESCE(stats.average, 0),
                reviews_count = COALESCE(stats.total, 0)
            FROM (
                SELECT product_id, ROUND(AVG(rating)::numeric, 2) AS average, COUNT(*) AS total
                FROM reviews
                WHERE status = 'approved'
                GROUP BY product_id
            ) AS stats
            WHERE products.id = stats.product_id
        ");
    }
}
