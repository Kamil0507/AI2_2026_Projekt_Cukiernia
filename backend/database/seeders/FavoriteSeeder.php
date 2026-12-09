<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Listy ulubionych wyrobow.
 */
class FavoriteSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::query()
            ->where('role', UserRole::Customer->value)
            ->pluck('id');

        $products = Product::query()->where('is_active', true)->pluck('id');

        $rows = [];
        $now = now();

        foreach ($customers as $customerId) {
            if (! fake()->boolean(45)) {
                continue;
            }

            foreach ($products->random(fake()->numberBetween(1, 8)) as $productId) {
                $rows[] = [
                    'user_id' => $customerId,
                    'product_id' => $productId,
                    'created_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('favorites')->insertOrIgnore($chunk);
        }

        $this->command?->info(sprintf('  Ulubione: %d', DB::table('favorites')->count()));
    }
}
