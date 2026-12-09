<?php

declare(strict_types=1);

use App\Enums\ProductType;
use App\Enums\ProductUnit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();

            // Kategoria jest wymagana, ale jej usuniecie nie moze skasowac
            // asortymentu - obsluga najpierw przepina produkty.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();

            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('sku', 40)->unique();
            $table->string('short_description', 255)->nullable();
            $table->text('description')->nullable();

            // Ceny trzymamy netto; VAT doliczamy przy wyliczaniu koszyka,
            // bo stawka rozni sie miedzy wyrobami ciastkarskimi a akcesoriami.
            $table->decimal('price_net', 10, 2);
            $table->decimal('tax_rate', 5, 2)->default(5.00);

            $table->string('type', 20)->default(ProductType::Simple->value)->index();
            $table->string('unit', 20)->default(ProductUnit::Piece->value);

            // Ile godzin przed odbiorem trzeba zlozyc zamowienie.
            // Paczki 4 h, tort weselny 72 h - to steruje walidacja terminu.
            $table->unsignedSmallInteger('lead_time_hours')->default(4);

            // Lista alergenow; filtr "bez glutenu" dziala po tym polu.
            $table->jsonb('allergens')->nullable();

            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_featured')->default(false)->index();

            // Liczniki przepisywane po zatwierdzeniu recenzji i po wydaniu
            // zamowienia. Dzieki nim lista nie liczy agregatow przy kazdym
            // zapytaniu - a jest to najczesciej odpytywany zasob w aplikacji.
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->unsignedInteger('sold_count')->default(0);

            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            // Pod sortowanie i filtrowanie listy katalogu.
            $table->index(['category_id', 'is_active']);
            $table->index('price_net');
            $table->index('avg_rating');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
