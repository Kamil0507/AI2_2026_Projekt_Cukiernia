<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Jednostka sprzedazy. Ciasta w kawalkach ida na sztuki, mazurki na wage.
 */
enum ProductUnit: string
{
    case Piece = 'piece';
    case Kilogram = 'kilogram';

    public function label(): string
    {
        return match ($this) {
            self::Piece => 'szt.',
            self::Kilogram => 'kg',
        };
    }
}
