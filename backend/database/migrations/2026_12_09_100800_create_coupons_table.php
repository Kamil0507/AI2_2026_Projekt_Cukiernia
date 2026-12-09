<?php

declare(strict_types=1);

use App\Enums\CouponType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table): void {
            $table->id();

            $table->string('code', 40)->unique();
            $table->string('description', 200)->nullable();

            $table->string('type', 20)->default(CouponType::Percent->value);

            // Procent albo zlotowki - zalezy od type. Jedna kolumna zamiast
            // dwoch nullowalnych, bo kupon zawsze ma dokladnie jedna wartosc.
            $table->decimal('value', 10, 2);

            $table->decimal('min_cart_total', 10, 2)->nullable();

            // Gorne ograniczenie rabatu procentowego: -20% na tort weselny
            // bez tego potrafi wyciac z marzy wiecej, niz cukiernia zamierzala.
            $table->decimal('max_discount', 10, 2)->nullable();

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedSmallInteger('usage_limit_per_user')->nullable();
            $table->unsignedInteger('used_count')->default(0);

            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();

            $table->index(['starts_at', 'ends_at']);
        });

        // Ograniczenia kuponu. Brak wierszy = kupon dziala na caly katalog.
        Schema::create('coupon_product', function (Blueprint $table): void {
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            $table->primary(['coupon_id', 'product_id']);
        });

        Schema::create('category_coupon', function (Blueprint $table): void {
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();

            $table->primary(['coupon_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_coupon');
        Schema::dropIfExists('coupon_product');
        Schema::dropIfExists('coupons');
    }
};
