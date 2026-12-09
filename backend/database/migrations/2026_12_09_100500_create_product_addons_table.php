<?php

declare(strict_types=1);

use App\Enums\AddonType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_addons', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            // "Napis na torcie", "Rodzaj kremu", "Dodatki"
            $table->string('name', 120);
            $table->string('type', 20)->default(AddonType::Select->value);
            $table->string('hint', 200)->nullable();

            $table->boolean('is_required')->default(false);

            // Dotyczy tylko dodatkow tekstowych - na torcie miesci sie
            // skonczona liczba znakow.
            $table->unsignedSmallInteger('max_length')->nullable();

            $table->unsignedSmallInteger('position')->default(0);

            $table->timestamps();

            $table->index(['product_id', 'position']);
        });

        Schema::create('addon_options', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('product_addon_id')->constrained()->cascadeOnDelete();

            $table->string('label', 120);
            $table->decimal('price_net', 10, 2)->default(0);
            $table->unsignedSmallInteger('position')->default(0);

            $table->timestamps();

            $table->index(['product_addon_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addon_options');
        Schema::dropIfExists('product_addons');
    }
};
