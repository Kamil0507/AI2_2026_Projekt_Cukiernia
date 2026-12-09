<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            $table->string('path');
            $table->string('alt', 160)->nullable();

            // Wymiary zapisywane przy wgraniu pliku, nie liczone przy
            // kazdym zapytaniu. Frontend ustawia z nich width i height
            // na <img>, dzieki czemu obrazek ma od razu wlasciwe proporcje
            // i uklad strony nie skacze podczas ladowania.
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();

            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_primary')->default(false);

            $table->timestamps();

            $table->index(['product_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
