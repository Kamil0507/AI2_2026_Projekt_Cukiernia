<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('????##')),
            'description' => fake()->sentence(6),
            'type' => CouponType::Percent,
            'value' => fake()->randomElement([5, 10, 15, 20]),
            'min_cart_total' => fake()->randomElement([null, 50, 100]),
            'max_discount' => 50,
            'starts_at' => now()->subDays(7),
            'ends_at' => now()->addDays(30),
            'usage_limit' => fake()->randomElement([null, 100, 500]),
            'usage_limit_per_user' => fake()->randomElement([null, 1, 3]),
            'is_active' => true,
        ];
    }

    public function fixedCart(float $value): static
    {
        return $this->state(fn (): array => [
            'type' => CouponType::FixedCart,
            'value' => $value,
            'max_discount' => null,
        ]);
    }

    public function fixedProduct(float $value): static
    {
        return $this->state(fn (): array => [
            'type' => CouponType::FixedProduct,
            'value' => $value,
            'max_discount' => null,
        ]);
    }

    /** Kupon, ktory juz wygasl - do testow walidacji. */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'starts_at' => now()->subDays(60),
            'ends_at' => now()->subDays(1),
        ]);
    }

    public function exhausted(): static
    {
        return $this->state(fn (): array => [
            'usage_limit' => 10,
            'used_count' => 10,
        ]);
    }
}
