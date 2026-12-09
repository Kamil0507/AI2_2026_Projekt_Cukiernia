<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AddonOptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pojedyncza opcja dodatku, np. "krem maslany" albo "swieczki (6 szt.)".
 */
class AddonOption extends Model
{
    /** @use HasFactory<AddonOptionFactory> */
    use HasFactory;

    protected $fillable = [
        'product_addon_id',
        'label',
        'price_net',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_net' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<ProductAddon, $this> */
    public function addon(): BelongsTo
    {
        return $this->belongsTo(ProductAddon::class, 'product_addon_id');
    }
}
