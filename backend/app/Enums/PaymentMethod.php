<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Sposob zaplaty.
 *
 * Odbior jest osobisty, wiec platnosc przy odbiorze jest domyslna.
 * Platnosc online jest symulowana - nie integrujemy prawdziwego operatora.
 */
enum PaymentMethod: string
{
    case OnPickup = 'on_pickup';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::OnPickup => 'Platnosc przy odbiorze',
            self::Online => 'Platnosc online',
        };
    }
}
