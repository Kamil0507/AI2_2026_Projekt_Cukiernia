<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Ruch na koncie punktow lojalnosciowych.
 *
 * Saldo klienta to suma tych wpisow - nigdy nie modyfikujemy go "w miejscu",
 * zeby kazda zmiana miala slad i dala sie wytlumaczyc klientowi.
 */
enum LoyaltyTransactionType: string
{
    /** Naliczenie za odebrane zamowienie. */
    case Earn = 'earn';

    /** Wydanie punktow jako rabat. */
    case Spend = 'spend';

    /** Zwrot punktow po anulowaniu zamowienia. */
    case Refund = 'refund';

    /** Reczna korekta przez administratora. */
    case Adjust = 'adjust';

    public function label(): string
    {
        return match ($this) {
            self::Earn => 'Naliczenie',
            self::Spend => 'Wykorzystanie',
            self::Refund => 'Zwrot',
            self::Adjust => 'Korekta',
        };
    }
}
