<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_capacities', function (Blueprint $table): void {
            $table->id();

            // Odpowiednik stanu magazynowego ze sklepu, ale liczony na dzien,
            // a nie globalnie: cukiernia nie trzyma zapasu, tylko ma
            // skonczona moc produkcyjna kazdego dnia z osobna.
            //
            // product_id = null oznacza limit zbiorczy dla calej cukierni
            // (ile zamowien dziennie obsluzy zaplecze).
            $table->foreignId('product_id')->nullable()
                ->constrained()->cascadeOnDelete();

            $table->date('capacity_date');

            $table->unsignedSmallInteger('max_quantity');
            $table->unsignedSmallInteger('reserved_quantity')->default(0);

            $table->timestamps();

            // Jeden limit na produkt i dzien. PostgreSQL traktuje NULL-e
            // jako rozne, wiec limit zbiorczy chronimy dodatkowo indeksem
            // czesciowym nizej.
            $table->unique(['product_id', 'capacity_date']);
            $table->index('capacity_date');
        });

        // Tylko jeden limit zbiorczy (product_id IS NULL) na dzien.
        DB::statement(
            'CREATE UNIQUE INDEX daily_capacities_global_unique
             ON daily_capacities (capacity_date)
             WHERE product_id IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_capacities');
    }
};
