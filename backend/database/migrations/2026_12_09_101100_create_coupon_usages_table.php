<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_usages', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // Ile kupon rzeczywiscie dal rabatu - potrzebne do raportu
            // skutecznosci promocji.
            $table->decimal('discount_amount', 10, 2);

            $table->timestamp('used_at')->useCurrent();

            // Limit uzyc na klienta liczymy z tej tabeli, nie z licznika
            // na kuponie - licznik mowi tylko, ile razy uzyto go w ogole.
            $table->index(['coupon_id', 'user_id']);
            $table->unique('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_usages');
    }
};
