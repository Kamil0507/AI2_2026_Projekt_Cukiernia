<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $servings = fake()->randomElement([8, 12, 16, 24]);

        return [
            'product_id' => Product::factory(),
            'name' => "Srednica {$servings} cm",
            'sku' => strtoupper(fake()->unique()->bothify('WR-#####')),
            'price_net' => fake()->randomFloat(2, 80, 400),
            'weight_g' => $servings * 150,
            'servings' => $servings,
            'position' => 0,
            'is_active' => true,
        ];
    }

    /** Konkretny rozmiar tortu wraz z wyliczona cena i waga. */
    public function size(int $diameterCm, int $servings, float $priceNet, int $position = 0): static
    {
        return $this->state(fn (): array => [
            'name' => "Srednica {$diameterCm} cm / {$servings} porcji",
            'price_net' => $priceNet,
            'weight_g' => $servings * 150,
            'servings' => $servings,
            'position' => $position,
        ]);
    }
}
