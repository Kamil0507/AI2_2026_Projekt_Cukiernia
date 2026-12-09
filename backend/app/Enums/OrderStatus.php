<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Stany zamowienia.
 *
 * Przejscia opisuje allowedTransitions() i jest to JEDYNE miejsce, w ktorym
 * sa zdefiniowane. Kontroler nie decyduje, czy zmiana statusu jest dozwolona -
 * pyta o to enum.
 *
 *   new -> confirmed -> in_production -> ready -> picked_up
 *    \________\_____________\_____________\-> cancelled
 *                                          \-> no_show
 */
enum OrderStatus: string
{
    /** Zlozone przez klienta, czeka na potwierdzenie przez obsluge. */
    case New = 'new';

    /** Przyjete do realizacji. */
    case Confirmed = 'confirmed';

    /** Na zapleczu, w trakcie wypieku. */
    case InProduction = 'in_production';

    /** Czeka na ladzie na klienta. */
    case Ready = 'ready';

    /** Wydane klientowi - stan koncowy, dopiero tu naliczamy punkty. */
    case PickedUp = 'picked_up';

    /** Anulowane - stan koncowy, zwalnia rezerwacje. */
    case Cancelled = 'cancelled';

    /** Nieodebrane w terminie - stan koncowy, liczy sie do kar. */
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nowe',
            self::Confirmed => 'Przyjete',
            self::InProduction => 'W przygotowaniu',
            self::Ready => 'Gotowe do odbioru',
            self::PickedUp => 'Wydane',
            self::Cancelled => 'Anulowane',
            self::NoShow => 'Nieodebrane',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Confirmed => 'info',
            self::InProduction => 'warning',
            self::Ready => 'success',
            self::PickedUp => 'neutral',
            self::Cancelled => 'danger',
            self::NoShow => 'danger',
        };
    }

    /** Stan koncowy - nic z niego nie wychodzi. */
    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /** Czy zamowienie wciaz blokuje miejsce w slocie i limit produkcji. */
    public function reservesCapacity(): bool
    {
        return in_array($this, [self::New, self::Confirmed, self::InProduction, self::Ready], true);
    }

    /**
     * Stany osiagalne z tego stanu.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::InProduction, self::Cancelled],
            self::InProduction => [self::Ready, self::Cancelled],
            self::Ready => [self::PickedUp, self::NoShow, self::Cancelled],
            self::PickedUp, self::Cancelled, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** Stany, w ktorych klient moze jeszcze sam anulowac zamowienie. */
    public function isCancellableByCustomer(): bool
    {
        return in_array($this, [self::New, self::Confirmed], true);
    }
}
