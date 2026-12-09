<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Ustawienia cukierni.
 *
 * Wartosci domyslne zna tez repozytorium ustawien, wiec aplikacja dziala
 * bez tych wierszy. Seeder wpisuje je po to, zeby administrator zobaczyl
 * w panelu, co w ogole da sie ustawic.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'loyalty.points_per_pln',
                'value' => 0.1,
                'description' => 'Ile punktow klient dostaje za zlotowke (0.1 = 1 punkt za 10 zl).',
            ],
            [
                'key' => 'loyalty.pln_per_point',
                'value' => 0.1,
                'description' => 'Ile zlotych rabatu daje jeden punkt.',
            ],
            [
                'key' => 'loyalty.max_discount_percent',
                'value' => 20,
                'description' => 'Jaka czesc zamowienia wolno oplacic punktami.',
            ],
            [
                'key' => 'orders.cancellation_window_hours',
                'value' => 24,
                'description' => 'Ile godzin przed odbiorem klient moze jeszcze anulowac sam.',
            ],
            [
                'key' => 'orders.no_show_limit',
                'value' => 3,
                'description' => 'Po tylu nieodebranych zamowieniach zostaje tylko platnosc online.',
            ],
            [
                'key' => 'orders.number_prefix',
                'value' => 'CK',
                'description' => 'Prefiks numeru zamowienia.',
            ],
            [
                'key' => 'pickup.slot_minutes',
                'value' => 30,
                'description' => 'Dlugosc okienka odbioru w minutach.',
            ],
            [
                'key' => 'pickup.days_ahead',
                'value' => 30,
                'description' => 'Na ile dni w przod generujemy terminy odbioru.',
            ],
            [
                'key' => 'production.default_daily_limit',
                'value' => 80,
                'description' => 'Ile zamowien dziennie obsluzy zaplecze, gdy nie ustawiono inaczej.',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::query()->updateOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'description' => $setting['description']],
            );
        }
    }
}
