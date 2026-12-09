<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AddonType;
use App\Models\Product;
use App\Models\ProductAddon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductAddon>
 */
class ProductAddonFactory extends Factory
{
    protected $model = ProductAddon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => 'Dodatek',
            'type' => AddonType::Select,
            'hint' => null,
            'is_required' => false,
            'max_length' => null,
            'position' => 0,
        ];
    }

    /** Napis na torcie - pole tekstowe z limitem znakow. */
    public function inscription(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Napis na torcie',
            'type' => AddonType::Text,
            'hint' => 'Na torcie miesci sie okolo 40 znakow.',
            'max_length' => 40,
            'position' => 0,
        ]);
    }

    public function choice(string $name, int $position = 1): static
    {
        return $this->state(fn (): array => [
            'name' => $name,
            'type' => AddonType::Select,
            'is_required' => true,
            'position' => $position,
        ]);
    }

    public function extras(string $name = 'Dodatki', int $position = 2): static
    {
        return $this->state(fn (): array => [
            'name' => $name,
            'type' => AddonType::Checkbox,
            'position' => $position,
        ]);
    }
}
