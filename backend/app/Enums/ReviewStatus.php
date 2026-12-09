<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Recenzje przechodza moderacje - publiczne sa tylko zatwierdzone.
 */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Oczekuje na moderacje',
            self::Approved => 'Opublikowana',
            self::Rejected => 'Odrzucona',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
