<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Zamowienie - tabela transakcji calego systemu.
 *
 * @property OrderStatus $status
 * @property PaymentMethod $payment_method
 * @property PaymentStatus $payment_status
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'number',
        'user_id',
        'pickup_point_id',
        'pickup_slot_id',
        'pickup_at',
        'status',
        'payment_method',
        'payment_status',
        'subtotal_net',
        'discount_total',
        'tax_total',
        'loyalty_discount',
        'total_gross',
        'coupon_id',
        'coupon_code',
        'points_earned',
        'points_spent',
        'customer_note',
        'internal_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pickup_at' => 'datetime',
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'subtotal_net' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'loyalty_discount' => 'decimal:2',
            'total_gross' => 'decimal:2',
            'points_earned' => 'integer',
            'points_spent' => 'integer',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PickupPoint, $this> */
    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class);
    }

    /** @return BelongsTo<PickupSlot, $this> */
    public function pickupSlot(): BelongsTo
    {
        return $this->belongsTo(PickupSlot::class);
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderStatusHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Czy klient moze jeszcze sam anulowac.
     *
     * Dwa warunki naraz: status na to pozwala ORAZ nie minelo okno czasowe
     * przed odbiorem. Dla wyrobow na zamowienie okno jest dluzsze, bo
     * cukiernia zaczyna prace wczesniej.
     */
    public function isCancellableByCustomer(int $windowHours = 24): bool
    {
        if (! $this->status->isCancellableByCustomer()) {
            return false;
        }

        return $this->pickup_at->isAfter(now()->addHours($windowHours));
    }

    /**
     * Zamowienia na dany dzien - najczestsze zapytanie panelu obslugi.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeForPickupDate(Builder $query, string $date): void
    {
        $query->whereDate('pickup_at', $date);
    }

    /**
     * Zamowienia wciaz blokujace miejsca w slotach i limity produkcji.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [
            OrderStatus::New->value,
            OrderStatus::Confirmed->value,
            OrderStatus::InProduction->value,
            OrderStatus::Ready->value,
        ]);
    }
}
