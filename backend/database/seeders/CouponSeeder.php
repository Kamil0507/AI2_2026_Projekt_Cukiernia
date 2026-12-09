<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

/**
 * Kupony rabatowe.
 *
 * Celowo rozne przypadki brzegowe: kupon wygasly, kupon z wyczerpanym
 * limitem i kupon ograniczony do kategorii. Bez nich walidacja kuponu
 * nie ma czego odrzucac podczas demonstracji.
 */
class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::factory()->create([
            'code' => 'POWITANIE10',
            'description' => 'Dziesiec procent na pierwsze zamowienie.',
            'value' => 10,
            'usage_limit_per_user' => 1,
            'max_discount' => 40,
        ]);

        Coupon::factory()->create([
            'code' => 'WEEKEND15',
            'description' => 'Pietnascie procent na zamowienia weekendowe.',
            'value' => 15,
            'min_cart_total' => 80,
            'max_discount' => 60,
        ]);

        Coupon::factory()->fixedCart(25)->create([
            'code' => 'MINUS25',
            'description' => 'Dwadziescia piec zlotych rabatu od stu zlotych.',
            'min_cart_total' => 100,
        ]);

        Coupon::factory()->fixedProduct(5)->create([
            'code' => 'PACZEK5',
            'description' => 'Piec zlotych taniej na kazdy paczek.',
        ]);

        $cakes = Category::query()->where('slug', 'torty-urodzinowe')->first();

        $cakeCoupon = Coupon::factory()->create([
            'code' => 'TORT20',
            'description' => 'Dwadziescia procent na torty urodzinowe.',
            'value' => 20,
            'max_discount' => 80,
        ]);

        if ($cakes !== null) {
            $cakeCoupon->categories()->attach($cakes->id);
        }

        // Przypadki, ktore walidacja ma odrzucic.
        Coupon::factory()->expired()->create([
            'code' => 'LATO2026',
            'description' => 'Promocja wakacyjna - juz nieaktywna.',
        ]);

        Coupon::factory()->exhausted()->create([
            'code' => 'PIERWSZE10',
            'description' => 'Limit uzyc wyczerpany.',
        ]);

        Coupon::factory()->count(5)->create();

        $this->command?->info(sprintf('  Kupony: %d', Coupon::query()->count()));
    }
}
