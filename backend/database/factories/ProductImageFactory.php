<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    protected $model = ProductImage::class;

    /**
     * Rozne proporcje celowo: kafelek katalogu ma poprawnie obsluzyc
     * zdjecie pionowe i poziome, a nie tylko kwadrat z przykladu.
     *
     * @var array<int, array{int, int}>
     */
    private const SIZES = [[1200, 800], [1000, 1000], [900, 1200], [1600, 900]];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$width, $height] = fake()->randomElement(self::SIZES);

        return [
            'product_id' => Product::factory(),
            'path' => 'products/'.fake()->uuid().'.jpg',
            'alt' => fake()->sentence(5),
            'width' => $width,
            'height' => $height,
            'position' => 0,
            'is_primary' => false,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (): array => [
            'is_primary' => true,
            'position' => 0,
        ]);
    }
}
