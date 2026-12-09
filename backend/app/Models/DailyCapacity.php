<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DailyCapacityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Limit produkcji na dany dzien.
 *
 * product_id puste oznacza limit zbiorczy calej cukierni: ile zamowien
 * zaplecze jest w stanie zrobic tego dnia niezaleznie od asortymentu.
 */
class DailyCapacity extends Model
{
    /** @use HasFactory<DailyCapacityFactory> */
    use HasFactory;

    protected $table = 'daily_capacities';

    protected $fillable = [
        'product_id',
        'capacity_date',
        'max_quantity',
        'reserved_quantity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity_date' => 'date',
            'max_quantity' => 'integer',
            'reserved_quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function remaining(): int
    {
        return max(0, $this->max_quantity - $this->reserved_quantity);
    }

    public function canFit(int $quantity): bool
    {
        return $this->reserved_quantity + $quantity <= $this->max_quantity;
    }

    public function isGlobal(): bool
    {
        return $this->product_id === null;
    }
}
