<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PickupSlotFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Okienko czasowe odbioru w konkretnym punkcie.
 *
 * Odpowiednik metody wysylki ze sklepu internetowego: klient nie wybiera
 * kuriera, tylko kwadrans, w ktorym podejdzie po zamowienie.
 */
class PickupSlot extends Model
{
    /** @use HasFactory<PickupSlotFactory> */
    use HasFactory;

    protected $fillable = [
        'pickup_point_id',
        'slot_date',
        'start_time',
        'end_time',
        'capacity',
        'reserved_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot_date' => 'date',
            'capacity' => 'integer',
            'reserved_count' => 'integer',
        ];
    }

    /** @return BelongsTo<PickupPoint, $this> */
    public function point(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class, 'pickup_point_id');
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function hasRoom(): bool
    {
        return $this->reserved_count < $this->capacity;
    }

    public function freeSlots(): int
    {
        return max(0, $this->capacity - $this->reserved_count);
    }

    /** Pelny moment odbioru - data okienka zlaczona z godzina poczatku. */
    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(
            $this->slot_date->format('Y-m-d').' '.$this->start_time
        );
    }

    /**
     * Okienka, ktore jeszcze da sie zarezerwowac.
     *
     * @param  Builder<PickupSlot>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereColumn('reserved_count', '<', 'capacity')
            ->where('slot_date', '>=', now()->toDateString());
    }
}
