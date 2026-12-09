<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pozycja zamowienia.
 *
 * Nazwa, SKU, cena i stawka VAT sa przepisane w chwili zlozenia zamowienia.
 * Zmiana cennika albo wycofanie wyrobu z katalogu nie moze przepisac
 * rachunku sprzed miesiaca.
 */
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'name_snapshot',
        'sku_snapshot',
        'unit_price_net',
        'tax_rate',
        'quantity',
        'addons',
        'line_total_gross',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price_net' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'quantity' => 'integer',
            'addons' => 'array',
            'line_total_gross' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
