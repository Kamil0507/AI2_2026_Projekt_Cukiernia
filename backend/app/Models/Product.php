<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductType;
use App\Enums\ProductUnit;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Wyrob cukierni.
 *
 * @property ProductType $type
 * @property ProductUnit $unit
 * @property string $price_net
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'short_description',
        'description',
        'price_net',
        'tax_rate',
        'type',
        'unit',
        'lead_time_hours',
        'allergens',
        'is_active',
        'is_featured',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_net' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'avg_rating' => 'decimal:2',
            'type' => ProductType::class,
            'unit' => ProductUnit::class,
            'allergens' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'lead_time_hours' => 'integer',
            'reviews_count' => 'integer',
            'sold_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    /** @return HasOne<ProductImage, $this> */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position');
    }

    /** @return HasMany<ProductAddon, $this> */
    public function addons(): HasMany
    {
        return $this->hasMany(ProductAddon::class)->orderBy('position');
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return HasMany<DailyCapacity, $this> */
    public function capacities(): HasMany
    {
        return $this->hasMany(DailyCapacity::class);
    }

    /**
     * Produkty widoczne dla niezalogowanego goscia.
     *
     * @param  Builder<Product>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /** Cena brutto pojedynczej sztuki w cenniku. */
    public function priceGross(): string
    {
        $net = (float) $this->price_net;
        $rate = (float) $this->tax_rate;

        return number_format($net * (1 + $rate / 100), 2, '.', '');
    }
}
