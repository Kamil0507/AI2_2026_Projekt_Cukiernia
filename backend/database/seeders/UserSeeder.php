<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Konta do demonstracji oraz tlo dla list i statystyk.
 *
 * Trzy konta nazwane (po jednym na role) trafiaja do Readme - przy
 * oddawaniu projektu ktos musi sie czyms zalogowac.
 */
class UserSeeder extends Seeder
{
    public const PASSWORD = 'haslo1234';

    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Anna',
            'surname' => 'Kowalska',
            'email' => 'admin@cukiernia.test',
            'phone' => '500100200',
        ]);

        User::factory()->staff()->create([
            'name' => 'Marek',
            'surname' => 'Wisniewski',
            'email' => 'obsluga@cukiernia.test',
            'phone' => '500100201',
        ]);

        User::factory()->create([
            'name' => 'Jan',
            'surname' => 'Nowak',
            'email' => 'klient@cukiernia.test',
            'phone' => '500100202',
        ]);

        // Druga osoba na zapleczu - zeby historia statusow miala wiecej
        // niz jednego autora.
        User::factory()->staff()->create([
            'name' => 'Ewa',
            'surname' => 'Zielinska',
            'email' => 'cukiernik@cukiernia.test',
        ]);

        // Tlo: klienci do list, filtrow i statystyk.
        User::factory()->count(196)->create();

        // Kilka kont nietypowych, zeby panel admina mial co pokazywac:
        // zablokowane konto i konto z wlaczonym drugim skladnikiem.
        User::factory()->count(4)->inactive()->create();
        User::factory()->count(3)->withTotp()->create();

        $this->command?->info(sprintf(
            '  Konta: %d (w tym %d administratorow, %d obslugi)',
            User::query()->count(),
            User::query()->where('role', UserRole::Admin->value)->count(),
            User::query()->where('role', UserRole::Staff->value)->count(),
        ));
    }
}
