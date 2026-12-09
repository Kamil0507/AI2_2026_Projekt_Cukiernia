<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ustawienia cukierni: kurs punktow, prog rabatu z punktow,
        // domyslny czas realizacji, dni wolne od wypieku.
        //
        // Jeden wiersz na ustawienie, wartosc jako JSON, zeby liczba,
        // tekst i lista mieszkaly w tej samej tabeli bez kolumn
        // "value_int", "value_text" i reszty tego zoo.
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key', 80)->primary();
            $table->jsonb('value');
            $table->string('description', 200)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
