<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AddonOption;
use App\Models\ProductAddon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AddonOption>
 */
class AddonOptionFactory extends Factory
{
    protected $model = AddonOption::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_addon_id' => ProductAddon::factory(),
            'label' => fake()->word(),
            'price_net' => fake()->randomElement([0, 0, 5, 10, 15]),
            'position' => 0,
        ];
    }

    public function option(string $label, float $priceNet, int $position = 0): static
    {
        return $this->state(fn (): array => [
            'label' => $label,
            'price_net' => $priceNet,
            'position' => $position,
        ]);
    }
}
