<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table): void {
            $table->id();

            // Koszyk nalezy albo do zalogowanego klienta, albo do goscia
            // identyfikowanego tokenem z przegladarki. Po zalogowaniu
            // koszyk goscia jest scalany z koszykiem konta.
            $table->foreignId('user_id')->nullable()
                ->constrained()->cascadeOnDelete();
            $table->string('session_token', 64)->nullable()->unique();

            $table->foreignId('coupon_id')->nullable()
                ->constrained()->nullOnDelete();

            // Porzucone koszyki goscia kasuje zaplanowane sprzatanie.
            $table->timestamp('expires_at')->nullable()->index();

            $table->timestamps();

            $table->index('user_id');
        });

        Schema::create('cart_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()
                ->constrained()->cascadeOnDelete();

            $table->unsignedSmallInteger('quantity')->default(1);

            // Cena zapamietana w chwili dodania. Gdy cukiernia podniesie
            // cennik, klient widzi to przy przeliczeniu koszyka, a nie
            // dopiero na podsumowaniu zamowienia.
            $table->decimal('unit_price_net', 10, 2);

            // Wybrane dodatki: identyfikatory opcji i tresc wpisana przez
            // klienta (napis na torcie).
            $table->jsonb('addons')->nullable();

            $table->timestamps();

            $table->index('cart_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
