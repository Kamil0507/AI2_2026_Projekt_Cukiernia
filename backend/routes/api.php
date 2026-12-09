<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API - wersja 1
|--------------------------------------------------------------------------
|
| Wszystkie zasoby siedza pod /api/v1. Wersja w adresie, a nie w naglowku,
| zeby dalo sie klikac po API z przegladarki i ze Swaggera.
|
| Trasy dokladamy w grupach odpowiadajacych podzialowi zadan z PLAN.md.
|
*/

Route::prefix('v1')->group(function (): void {

    /*
     * Sprawdzenie, czy backend odpowiada i czy widzi baze.
     * Uzywane przez start.bat oraz przez ekran startowy Angulara.
     */
    Route::get('/health', function (): array {
        $database = 'down';

        try {
            DB::connection()->getPdo();
            $database = 'up';
        } catch (Throwable) {
            // Brak polaczenia nie jest bledem tego endpointu - to jego wynik.
        }

        return [
            'status' => 'ok',
            'app' => config('app.name'),
            'time' => now()->toIso8601String(),
            'database' => $database,
        ];
    })->name('api.health');

    // --- Osoba 1: konta, uwierzytelnianie, uzytkownicy -------------------
    // Route::post('/auth/register', [RegisterController::class, 'store']);
    // Route::post('/auth/login', [LoginController::class, 'store']);

    // --- Osoba 2: katalog, obrazki, recenzje -----------------------------
    // Route::apiResource('products', ProductController::class)->only(['index', 'show']);

    // --- Osoba 3: koszyk, zamowienia, punkty odbioru ---------------------
    // Route::apiResource('orders', OrderController::class);

    // --- Osoba 4: kupony, lojalnosc, raporty -----------------------------
    // Route::get('/admin/reports/sales', [SalesReportController::class, 'show']);
});
