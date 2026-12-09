<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Rodzaj rabatu, odwzorowanie mechaniki kuponow ze sklepow internetowych.
 */
enum CouponType: string
{
    /** Procent od wartosci koszyka, ograniczony przez max_discount. */
    case Percent = 'percent';

    /** Kwota odejmowana od calego koszyka. */
    case FixedCart = 'fixed_cart';

    /** Kwota odejmowana od kazdej sztuki objetej kuponem. */
    case FixedProduct = 'fixed_product';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Procent od koszyka',
            self::FixedCart => 'Kwota od koszyka',
            self::FixedProduct => 'Kwota od produktu',
        };
    }

    /** Czy wartosc kuponu jest procentem (a nie kwota w zlotowkach). */
    public function isPercentage(): bool
    {
        return $this === self::Percent;
    }
}
