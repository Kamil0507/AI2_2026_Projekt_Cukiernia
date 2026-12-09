<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Rodzaj produktu.
 *
 * Prosty ma jedna cene (paczek, drozdzowka). Wariantowy sprzedaje sie
 * w rozmiarach i kazdy wariant ma wlasna cene oraz liczbe porcji (tort).
 */
enum ProductType: string
{
    case Simple = 'simple';
    case Variable = 'variable';

    public function label(): string
    {
        return match ($this) {
            self::Simple => 'Prosty',
            self::Variable => 'Z wariantami',
        };
    }

    public function hasVariants(): bool
    {
        return $this === self::Variable;
    }
}
