<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * Kwoty sa tu umowne - prawdziwe wylicza kalkulator koszyka przy
     * skladaniu zamowienia. Fabryka ma dac spojny rekord do testow,
     * a nie powtarzac logike biznesowa.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotalNet = fake()->randomFloat(2, 20, 400);
        $taxTotal = round($subtotalNet * 0.05, 2);

        return [
            'number' => 'CK-'.now()->year.'-'.fake()->unique()->numerify('######'),
            'user_id' => User::factory(),
            'pickup_point_id' => PickupPoint::factory(),
            'pickup_slot_id' => null,
            'pickup_at' => now()->addDays(fake()->numberBetween(1, 10)),
            'status' => OrderStatus::New,
            'payment_method' => PaymentMethod::OnPickup,
            'payment_status' => PaymentStatus::Unpaid,
            'subtotal_net' => $subtotalNet,
            'discount_total' => 0,
            'tax_total' => $taxTotal,
            'loyalty_discount' => 0,
            'total_gross' => round($subtotalNet + $taxTotal, 2),
            'points_earned' => 0,
            'points_spent' => 0,
            'customer_note' => fake()->boolean(20) ? fake()->sentence(8) : null,
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn (): array => ['status' => $status]);
    }

    /** Zamowienie zrealizowane: oplacone, wydane, z naliczonymi punktami. */
    public function pickedUp(): static
    {
        return $this->state(function (array $attributes): array {
            $pickupAt = fake()->dateTimeBetween('-8 months', '-1 day');

            return [
                'status' => OrderStatus::PickedUp,
                'payment_status' => PaymentStatus::Paid,
                'pickup_at' => $pickupAt,
                'ready_at' => $pickupAt,
                'picked_up_at' => $pickupAt,
                'points_earned' => (int) floor((float) $attributes['total_gross'] / 10),
                'created_at' => (clone $pickupAt)->modify('-3 days'),
            ];
        });
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => OrderStatus::Cancelled,
            'cancelled_at' => now()->subDays(fake()->numberBetween(1, 60)),
            'cancel_reason' => fake()->randomElement([
                'Zmiana planow klienta',
                'Blad w zamowieniu',
                'Brak surowca',
            ]),
        ]);
    }

    public function noShow(): static
    {
        return $this->state(fn (): array => [
            'status' => OrderStatus::NoShow,
            'pickup_at' => now()->subDays(fake()->numberBetween(2, 90)),
        ]);
    }
}
