<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    /**
     * Oceny przechylone w gore, bo tak wygladaja prawdziwe opinie
     * o jedzeniu - rozklad rowny dalby liste, ktora nic nie mowi.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'user_id' => User::factory(),
            'order_id' => Order::factory(),
            'rating' => fake()->randomElement([5, 5, 5, 4, 4, 4, 3, 3, 2, 1]),
            'title' => fake()->boolean(70) ? fake()->sentence(4) : null,
            'content' => fake()->paragraph(),
            'status' => ReviewStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => ReviewStatus::Pending]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => ['status' => ReviewStatus::Rejected]);
    }
}
