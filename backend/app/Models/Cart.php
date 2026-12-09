<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Koszyk - goscia (po tokenie sesji) albo zalogowanego klienta.
 */
class Cart extends Model
{
    protected $fillable = [
        'user_id',
        'session_token',
        'coupon_id',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    public function isEmpty(): bool
    {
        return $this->items()->doesntExist();
    }

    /**
     * Najdluzszy czas realizacji sposrod pozycji.
     *
     * Decyduje o tym, jak wczesny termin odbioru wolno w ogole wybrac:
     * koszyk z tortem weselnym nie pojdzie na jutro rano, nawet jesli
     * reszta pozycji to paczki.
     */
    public function requiredLeadTimeHours(): int
    {
        return (int) $this->items()
            ->join('products', 'products.id', '=', 'cart_items.product_id')
            ->max('products.lead_time_hours');
    }
}
