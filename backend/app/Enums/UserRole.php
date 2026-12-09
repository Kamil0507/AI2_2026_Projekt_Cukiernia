<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Role w systemie.
 *
 * Celowo trzy, bez systemu uprawnien z checkboxami. W cukierni realne
 * podzialy sa dokladnie trzy: ktos, kto kupuje, ktos, kto realizuje
 * zamowienia przy ladzie i na zapleczu, i ktos, kto odpowiada za konfiguracje.
 */
enum UserRole: string
{
    /** Pelny dostep: konta, kupony, ustawienia, raporty. */
    case Admin = 'admin';

    /** Obsluga i cukiernicy: zamowienia, katalog, limity produkcji, terminy. */
    case Staff = 'staff';

    /** Klient: wlasne zamowienia, recenzje, punkty. */
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Staff => 'Obsluga cukierni',
            self::Customer => 'Klient',
        };
    }

    /** Kolor znacznika w panelu; frontend nie zna nazw rol. */
    public function color(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Staff => 'info',
            self::Customer => 'neutral',
        };
    }

    /** Czy rola ma dostep do panelu zaplecza (obsluga albo administrator). */
    public function managesShop(): bool
    {
        return $this !== self::Customer;
    }
}
