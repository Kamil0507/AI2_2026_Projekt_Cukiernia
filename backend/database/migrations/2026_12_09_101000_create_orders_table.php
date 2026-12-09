<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabela transakcji calego systemu.
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();

            // Numer pokazywany klientowi: CK-2027-000123.
            $table->string('number', 20)->unique();

            // Konta sie nie usuwa, tylko wylacza - historia zamowien
            // musi zostac, chocby dla rozliczen.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            $table->foreignId('pickup_point_id')->constrained()->restrictOnDelete();
            $table->foreignId('pickup_slot_id')->nullable()
                ->constrained()->nullOnDelete();

            // Zdublowane z okienkiem celowo: okienko mozna skasowac przy
            // porzadkach w terminarzu, a data odbioru ma zostac w historii.
            $table->timestamp('pickup_at');

            $table->string('status', 20)->default(OrderStatus::New->value)->index();
            $table->string('payment_method', 20)->default(PaymentMethod::OnPickup->value);
            $table->string('payment_status', 20)->default(PaymentStatus::Unpaid->value)->index();

            // Kwoty wyliczane w jednym miejscu (kalkulator koszyka)
            // i zapisywane w komplecie, zeby dalo sie odtworzyc rachunek
            // bez powtarzania obliczen.
            $table->decimal('subtotal_net', 10, 2)->default(0);
            $table->decimal('discount_total', 10, 2)->default(0);
            $table->decimal('tax_total', 10, 2)->default(0);
            $table->decimal('loyalty_discount', 10, 2)->default(0);
            $table->decimal('total_gross', 10, 2)->default(0);

            $table->foreignId('coupon_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->string('coupon_code', 40)->nullable();

            $table->unsignedInteger('points_earned')->default(0);
            $table->unsignedInteger('points_spent')->default(0);

            $table->string('customer_note', 500)->nullable();
            $table->string('internal_note', 500)->nullable();

            $table->timestamp('ready_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 200)->nullable();

            $table->timestamps();

            // Kolejka zamowien na dzis i historia klienta - dwa najczestsze
            // zapytania w panelu.
            $table->index(['status', 'pickup_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('pickup_at');
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // Produkt moze zniknac z katalogu, rachunek zostaje - stad
            // komplet danych przepisanych w chwili zlozenia zamowienia.
            $table->foreignId('product_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()
                ->constrained()->nullOnDelete();

            $table->string('name_snapshot', 200);
            $table->string('sku_snapshot', 40);

            $table->decimal('unit_price_net', 10, 2);
            $table->decimal('tax_rate', 5, 2);
            $table->unsignedSmallInteger('quantity');
            $table->jsonb('addons')->nullable();
            $table->decimal('line_total_gross', 10, 2);

            $table->timestamps();

            $table->index('order_id');
            $table->index('product_id');
        });

        Schema::create('order_status_history', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);

            // Null oznacza zmiane automatyczna (np. oznaczenie nieodebranego).
            $table->foreignId('changed_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->string('comment', 300)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
