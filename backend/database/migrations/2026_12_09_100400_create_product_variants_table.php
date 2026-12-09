<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            // "Srednica 18 cm / 8 porcji"
            $table->string('name', 120);
            $table->string('sku', 40)->unique();

            // Pelna cena wariantu, nie doplata do ceny produktu: tort 24 cm
            // nie jest "tortem 18 cm plus cos", tylko innym wyrobem.
            $table->decimal('price_net', 10, 2);

            $table->unsignedInteger('weight_g')->nullable();
            $table->unsignedSmallInteger('servings')->nullable();

            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['product_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
