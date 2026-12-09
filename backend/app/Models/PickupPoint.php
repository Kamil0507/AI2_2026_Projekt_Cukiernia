<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PickupPointFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Punkt odbioru zamowien.
 */
class PickupPoint extends Model
{
    /** @use HasFactory<PickupPointFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'street',
        'city',
        'postal_code',
        'phone',
        'latitude',
        'longitude',
        'opening_hours',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'opening_hours' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<PickupSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(PickupSlot::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function fullAddress(): string
    {
        return "{$this->street}, {$this->postal_code} {$this->city}";
    }
}
