<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\LoyaltyTransactionType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\DailyCapacity;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\PickupPoint;
use App\Models\PickupSlot;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Zamowienia - tabela transakcji.
 *
 * Wiekszosc rekordow to historia z ostatnich miesiecy: bez niej raporty
 * sprzedazy i wykresy nie maja czego rysowac. Okolo stu zamowien jest
 * w toku, zeby kolejka na zapleczu nie byla pusta, a terminy odbioru
 * mialy realne obciazenie.
 */
class OrderSeeder extends Seeder
{
    private const HISTORICAL = 1400;

    private const ACTIVE = 120;

    /** Ile dni wstecz siega historia zamowien. */
    private const HISTORY_DAYS = 240;

    public function run(): void
    {
        $customers = User::query()
            ->where('role', UserRole::Customer->value)
            ->pluck('id');

        $staff = User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Staff->value])
            ->pluck('id');

        $products = Product::query()
            ->where('is_active', true)
            ->get(['id', 'name', 'sku', 'price_net', 'tax_rate']);

        $variants = ProductVariant::query()->get()->groupBy('product_id');
        $points = PickupPoint::query()->pluck('id');

        $sequence = 1;
        $items = [];
        $history = [];
        $loyalty = [];
        $soldCount = [];
        $slotReservations = [];
        $capacityReservations = [];

        // --- Historia -----------------------------------------------------
        for ($i = 0; $i < self::HISTORICAL; $i++) {
            $status = $this->historicalStatus();
            $pickupAt = CarbonImmutable::today()
                ->subDays(fake()->numberBetween(1, self::HISTORY_DAYS))
                ->setTime(fake()->numberBetween(8, 17), fake()->randomElement([0, 30]));

            $order = $this->createOrder(
                sequence: $sequence++,
                customerId: $customers->random(),
                pointId: $points->random(),
                slotId: null,
                pickupAt: $pickupAt,
                status: $status,
                products: $products,
                variants: $variants,
                items: $items,
                soldCount: $soldCount,
            );

            $this->appendHistory($history, $order, $status, $staff, $pickupAt);

            if ($status === OrderStatus::PickedUp) {
                $loyalty[] = [
                    'user_id' => $order->user_id,
                    'order_id' => $order->id,
                    'points' => $order->points_earned,
                    'type' => LoyaltyTransactionType::Earn->value,
                    'description' => 'Naliczenie za zamowienie '.$order->number,
                    'created_at' => $order->picked_up_at,
                    'updated_at' => $order->picked_up_at,
                ];
            }
        }

        // --- Zamowienia w toku -------------------------------------------
        $freeSlots = PickupSlot::query()
            ->where('slot_date', '>=', CarbonImmutable::today()->toDateString())
            ->get(['id', 'pickup_point_id', 'slot_date', 'start_time', 'capacity', 'reserved_count']);

        for ($i = 0; $i < self::ACTIVE && $freeSlots->isNotEmpty(); $i++) {
            $slot = $freeSlots->random();
            $reserved = $slotReservations[$slot->id] ?? 0;

            if ($reserved >= $slot->capacity) {
                continue;
            }

            $status = fake()->randomElement([
                OrderStatus::New,
                OrderStatus::New,
                OrderStatus::Confirmed,
                OrderStatus::Confirmed,
                OrderStatus::InProduction,
                OrderStatus::Ready,
            ]);

            $pickupAt = CarbonImmutable::parse(
                $slot->slot_date->format('Y-m-d').' '.$slot->start_time
            );

            $order = $this->createOrder(
                sequence: $sequence++,
                customerId: $customers->random(),
                pointId: $slot->pickup_point_id,
                slotId: $slot->id,
                pickupAt: $pickupAt,
                status: $status,
                products: $products,
                variants: $variants,
                items: $items,
                soldCount: $soldCount,
            );

            $slotReservations[$slot->id] = $reserved + 1;

            $dateKey = $slot->slot_date->format('Y-m-d');
            $capacityReservations[$dateKey] = ($capacityReservations[$dateKey] ?? 0) + 1;

            $this->appendHistory($history, $order, $status, $staff, $pickupAt);
        }

        $this->flush($items, $history, $loyalty);
        $this->applyReservations($slotReservations, $capacityReservations);
        $this->refreshCounters($soldCount);

        $this->command?->info(sprintf(
            '  Zamowienia: %d (pozycji: %d, wpisow historii: %d)',
            Order::query()->count(),
            OrderItem::query()->count(),
            OrderStatusHistory::query()->count(),
        ));
    }

    /**
     * Rozklad statusow w historii. Wiekszosc zamowien konczy sie odbiorem -
     * inaczej raport sprzedazy pokazywalby firme, ktora nie zarabia.
     */
    private function historicalStatus(): OrderStatus
    {
        return fake()->randomElement([
            ...array_fill(0, 86, OrderStatus::PickedUp),
            ...array_fill(0, 10, OrderStatus::Cancelled),
            ...array_fill(0, 4, OrderStatus::NoShow),
        ]);
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, Collection<int, ProductVariant>>  $variants
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, int>  $soldCount
     */
    private function createOrder(
        int $sequence,
        int $customerId,
        int $pointId,
        ?int $slotId,
        CarbonImmutable $pickupAt,
        OrderStatus $status,
        $products,
        $variants,
        array &$items,
        array &$soldCount,
    ): Order {
        $createdAt = $pickupAt->subDays(fake()->numberBetween(1, 5));

        $chosen = $products->random(fake()->numberBetween(1, 4));
        $chosen = $chosen instanceof Product ? collect([$chosen]) : $chosen;

        $subtotalNet = 0.0;
        $taxTotal = 0.0;
        $lines = [];

        foreach ($chosen as $product) {
            $variant = isset($variants[$product->id]) && $variants[$product->id]->isNotEmpty()
                ? $variants[$product->id]->random()
                : null;

            $unitPriceNet = (float) ($variant?->price_net ?? $product->price_net);
            $taxRate = (float) $product->tax_rate;
            $quantity = fake()->numberBetween(1, 3);

            $lineNet = $unitPriceNet * $quantity;
            $lineTax = round($lineNet * $taxRate / 100, 2);

            $subtotalNet += $lineNet;
            $taxTotal += $lineTax;

            $lines[] = [
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'name_snapshot' => $product->name.($variant ? ' - '.$variant->name : ''),
                'sku_snapshot' => $variant?->sku ?? $product->sku,
                'unit_price_net' => $unitPriceNet,
                'tax_rate' => $taxRate,
                'quantity' => $quantity,
                'addons' => null,
                'line_total_gross' => round($lineNet + $lineTax, 2),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];

            $soldCount[$product->id] = ($soldCount[$product->id] ?? 0) + $quantity;
        }

        $totalGross = round($subtotalNet + $taxTotal, 2);

        $order = Order::factory()->create([
            'number' => sprintf('CK-%d-%06d', $pickupAt->year, $sequence),
            'user_id' => $customerId,
            'pickup_point_id' => $pointId,
            'pickup_slot_id' => $slotId,
            'pickup_at' => $pickupAt,
            'status' => $status,
            'payment_method' => fake()->boolean(75) ? PaymentMethod::OnPickup : PaymentMethod::Online,
            'payment_status' => $status === OrderStatus::PickedUp ? PaymentStatus::Paid : PaymentStatus::Unpaid,
            'subtotal_net' => round($subtotalNet, 2),
            'discount_total' => 0,
            'tax_total' => round($taxTotal, 2),
            'loyalty_discount' => 0,
            'total_gross' => $totalGross,
            'points_earned' => $status === OrderStatus::PickedUp ? (int) floor($totalGross / 10) : 0,
            'points_spent' => 0,
            'ready_at' => in_array($status, [OrderStatus::Ready, OrderStatus::PickedUp], true) ? $pickupAt : null,
            'picked_up_at' => $status === OrderStatus::PickedUp ? $pickupAt : null,
            'cancelled_at' => $status === OrderStatus::Cancelled ? $createdAt->addHours(6) : null,
            'cancel_reason' => $status === OrderStatus::Cancelled
                ? fake()->randomElement(['Zmiana planow klienta', 'Blad w zamowieniu', 'Brak surowca'])
                : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        foreach ($lines as $line) {
            $items[] = ['order_id' => $order->id] + $line;
        }

        return $order;
    }

    /**
     * Sciezka statusow, ktora zamowienie przeszlo, zeby dojsc do stanu koncowego.
     *
     * @param  array<int, array<string, mixed>>  $history
     * @param  Collection<int, int>  $staff
     */
    private function appendHistory(
        array &$history,
        Order $order,
        OrderStatus $status,
        $staff,
        CarbonImmutable $pickupAt,
    ): void {
        $path = match ($status) {
            OrderStatus::New => [OrderStatus::New],
            OrderStatus::Confirmed => [OrderStatus::New, OrderStatus::Confirmed],
            OrderStatus::InProduction => [OrderStatus::New, OrderStatus::Confirmed, OrderStatus::InProduction],
            OrderStatus::Ready => [OrderStatus::New, OrderStatus::Confirmed, OrderStatus::InProduction, OrderStatus::Ready],
            OrderStatus::PickedUp => [OrderStatus::New, OrderStatus::Confirmed, OrderStatus::InProduction, OrderStatus::Ready, OrderStatus::PickedUp],
            OrderStatus::Cancelled => [OrderStatus::New, OrderStatus::Cancelled],
            OrderStatus::NoShow => [OrderStatus::New, OrderStatus::Confirmed, OrderStatus::InProduction, OrderStatus::Ready, OrderStatus::NoShow],
        };

        $previous = null;
        $at = CarbonImmutable::parse($order->created_at);

        foreach ($path as $step) {
            $history[] = [
                'order_id' => $order->id,
                'from_status' => $previous?->value,
                'to_status' => $step->value,
                // Zlozenie zamowienia robi klient, kolejne kroki obsluga.
                'changed_by' => $previous === null ? $order->user_id : $staff->random(),
                'comment' => null,
                'created_at' => $at->min($pickupAt),
            ];

            $previous = $step;
            $at = $at->addHours(fake()->numberBetween(2, 20));
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $history
     * @param  array<int, array<string, mixed>>  $loyalty
     */
    private function flush(array $items, array $history, array $loyalty): void
    {
        foreach (array_chunk($items, 500) as $chunk) {
            OrderItem::query()->insert($chunk);
        }

        foreach (array_chunk($history, 500) as $chunk) {
            OrderStatusHistory::query()->insert($chunk);
        }

        foreach (array_chunk($loyalty, 500) as $chunk) {
            LoyaltyTransaction::query()->insert($chunk);
        }
    }

    /**
     * Rezerwacje wynikajace z zamowien w toku.
     *
     * Dane startowe musza byc spojne: skoro zamowienie zajmuje okienko,
     * to licznik okienka ma to pokazywac - inaczej pierwsza proba
     * rezerwacji w aplikacji zobaczy wolne miejsca, ktorych nie ma.
     *
     * @param  array<int, int>  $slotReservations
     * @param  array<string, int>  $capacityReservations
     */
    private function applyReservations(array $slotReservations, array $capacityReservations): void
    {
        foreach ($slotReservations as $slotId => $count) {
            PickupSlot::query()->whereKey($slotId)->update(['reserved_count' => $count]);
        }

        foreach ($capacityReservations as $date => $count) {
            DailyCapacity::query()
                ->whereNull('product_id')
                ->whereDate('capacity_date', $date)
                ->update(['reserved_quantity' => $count]);
        }
    }

    /**
     * Liczniki sprzedazy na produktach i salda punktow klientow.
     *
     * @param  array<int, int>  $soldCount
     */
    private function refreshCounters(array $soldCount): void
    {
        foreach (array_chunk($soldCount, 200, true) as $chunk) {
            foreach ($chunk as $productId => $quantity) {
                Product::query()->whereKey($productId)->update(['sold_count' => $quantity]);
            }
        }

        // Saldo punktow to suma historii - liczymy je raz, na koniec.
        DB::statement('
            UPDATE users
            SET loyalty_points = COALESCE((
                SELECT SUM(points) FROM loyalty_transactions WHERE loyalty_transactions.user_id = users.id
            ), 0)
        ');

        // Licznik nieodebranych zamowien: od niego zalezy, czy klient
        // widzi jeszcze platnosc przy odbiorze.
        DB::statement("
            UPDATE users
            SET no_show_count = COALESCE((
                SELECT COUNT(*) FROM orders
                WHERE orders.user_id = users.id AND orders.status = 'no_show'
            ), 0)
        ");
    }
}
