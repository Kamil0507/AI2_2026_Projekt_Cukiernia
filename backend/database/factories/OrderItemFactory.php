<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unitPriceNet = fake()->randomFloat(2, 5, 150);
        $taxRate = 5.00;
        $quantity = fake()->numberBetween(1, 4);

        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'product_variant_id' => null,
            'name_snapshot' => fake()->words(3, true),
            'sku_snapshot' => strtoupper(fake()->bothify('??-####')),
            'unit_price_net' => $unitPriceNet,
            'tax_rate' => $taxRate,
            'quantity' => $quantity,
            'addons' => null,
            'line_total_gross' => round($unitPriceNet * $quantity * (1 + $taxRate / 100), 2),
        ];
    }

    /** Pozycja przepisana z istniejacego produktu, jak przy checkoucie. */
    public function fromProduct(Product $product, int $quantity = 1): static
    {
        return $this->state(function () use ($product, $quantity): array {
            $unitPriceNet = (float) $product->price_net;
            $taxRate = (float) $product->tax_rate;

            return [
                'product_id' => $product->id,
                'name_snapshot' => $product->name,
                'sku_snapshot' => $product->sku,
                'unit_price_net' => $unitPriceNet,
                'tax_rate' => $taxRate,
                'quantity' => $quantity,
                'line_total_gross' => round($unitPriceNet * $quantity * (1 + $taxRate / 100), 2),
            ];
        });
    }
}
