<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Rodzaj dodatku do produktu - odpowiednik opcji produktu w sklepie.
 *
 * Text   - klient wpisuje tresc (napis na torcie),
 * Select - wybiera jedna opcje z listy (rodzaj kremu),
 * Checkbox - zaznacza dowolnie wiele (swieczki, pudelko ozdobne).
 */
enum AddonType: string
{
    case Text = 'text';
    case Select = 'select';
    case Checkbox = 'checkbox';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Pole tekstowe',
            self::Select => 'Lista wyboru',
            self::Checkbox => 'Pola zaznaczane',
        };
    }

    /** Czy dodatek korzysta ze zdefiniowanych opcji, czy z wpisu klienta. */
    public function usesOptions(): bool
    {
        return $this !== self::Text;
    }
}
