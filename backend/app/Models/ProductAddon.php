<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AddonType;
use Database\Factories\ProductAddonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dodatek do wyrobu: napis na torcie, rodzaj kremu, swieczki.
 *
 * @property AddonType $type
 */
class ProductAddon extends Model
{
    /** @use HasFactory<ProductAddonFactory> */
    use HasFactory;

    protected $fillable = [
        'product_id',
        'name',
        'type',
        'hint',
        'is_required',
        'max_length',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AddonType::class,
            'is_required' => 'boolean',
            'max_length' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<AddonOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(AddonOption::class)->orderBy('position');
    }
}
