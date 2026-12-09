<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProductType;
use App\Enums\ProductUnit;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /** @var array<int, string> */
    private const ALLERGENS = ['gluten', 'mleko', 'jaja', 'orzechy', 'soja', 'sezam'];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::ucfirst(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'sku' => strtoupper(fake()->unique()->bothify('??-####')),
            'short_description' => fake()->sentence(8),
            'description' => fake()->paragraphs(2, true),
            'price_net' => fake()->randomFloat(2, 4, 180),
            // 5% na wyroby ciastkarskie, 23% na akcesoria i swieczki.
            'tax_rate' => fake()->randomElement([5.00, 5.00, 5.00, 8.00, 23.00]),
            'type' => ProductType::Simple,
            'unit' => ProductUnit::Piece,
            'lead_time_hours' => fake()->randomElement([4, 4, 12, 24, 48]),
            'allergens' => fake()->randomElements(self::ALLERGENS, fake()->numberBetween(0, 3)),
            'is_active' => true,
            'is_featured' => fake()->boolean(12),
            'published_at' => now()->subDays(fake()->numberBetween(0, 200)),
        ];
    }

    /** Wyrob sprzedawany w rozmiarach - wymaga wariantow. */
    public function variable(): static
    {
        return $this->state(fn (): array => [
            'type' => ProductType::Variable,
            'lead_time_hours' => fake()->randomElement([48, 72]),
        ]);
    }

    public function byWeight(): static
    {
        return $this->state(fn (): array => ['unit' => ProductUnit::Kilogram]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }
}
