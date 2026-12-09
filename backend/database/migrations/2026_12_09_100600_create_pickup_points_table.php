<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_points', function (Blueprint $table): void {
            $table->id();

            $table->string('name', 120);
            $table->string('street', 160);
            $table->string('city', 80);
            $table->string('postal_code', 10);
            $table->string('phone', 20)->nullable();

            // Pod ewentualna mape punktow odbioru.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Godziny otwarcia per dzien tygodnia; generator slotow
            // nie tworzy terminow poza nimi.
            $table->jsonb('opening_hours')->nullable();

            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
        });

        Schema::create('pickup_slots', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('pickup_point_id')->constrained()->cascadeOnDelete();

            $table->date('slot_date');
            $table->time('start_time');
            $table->time('end_time');

            // Ile zamowien obsluga wyda w tym okienku.
            $table->unsignedSmallInteger('capacity')->default(4);

            // Licznik podnoszony przy skladaniu zamowienia i zdejmowany
            // przy anulowaniu. Rezerwacja idzie w transakcji z blokada
            // wiersza, zeby dwoje klientow nie zajelo ostatniego miejsca.
            $table->unsignedSmallInteger('reserved_count')->default(0);

            $table->timestamps();

            // Jeden punkt nie moze miec dwoch okienek o tej samej porze.
            $table->unique(['pickup_point_id', 'slot_date', 'start_time']);
            $table->index(['slot_date', 'pickup_point_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_slots');
        Schema::dropIfExists('pickup_points');
    }
};
