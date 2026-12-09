<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_transactions', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()
                ->constrained()->nullOnDelete();

            // Dodatnie przy naliczeniu i zwrocie, ujemne przy wydaniu.
            // Historia jest ksiega: salda nie poprawiamy "w miejscu",
            // tylko dopisujemy korekte.
            $table->integer('points');

            $table->string('type', 20);
            $table->string('description', 200)->nullable();

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_transactions');
    }
};
