<?php

declare(strict_types=1);

use App\Enums\ReviewStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Recenzje wystawia sie tylko do odebranego zamowienia -
            // stad powiazanie, a nie samo pole "zweryfikowany zakup".
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            $table->unsignedTinyInteger('rating');
            $table->string('title', 120)->nullable();
            $table->text('content')->nullable();

            $table->string('status', 20)->default(ReviewStatus::Pending->value)->index();
            $table->foreignId('moderated_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();

            $table->timestamps();

            // Jedna opinia o produkcie na zamowienie.
            $table->unique(['product_id', 'user_id', 'order_id']);
            $table->index(['product_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
