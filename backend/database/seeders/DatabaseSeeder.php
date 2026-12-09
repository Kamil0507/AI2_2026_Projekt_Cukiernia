<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Dane startowe calej aplikacji.
 *
 * Kolejnosc ma znaczenie: zamowienia potrzebuja katalogu i terminow,
 * opinie potrzebuja odebranych zamowien.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            UserSeeder::class,
            CatalogSeeder::class,
            PickupSeeder::class,
            CapacitySeeder::class,
            CouponSeeder::class,
            OrderSeeder::class,
            ReviewSeeder::class,
            FavoriteSeeder::class,
        ]);

        $this->command?->newLine();
        $this->command?->info('Konta do logowania (haslo: '.UserSeeder::PASSWORD.')');
        $this->command?->line('  admin@cukiernia.test     - administrator');
        $this->command?->line('  obsluga@cukiernia.test   - obsluga cukierni');
        $this->command?->line('  klient@cukiernia.test    - klient');
    }
}
