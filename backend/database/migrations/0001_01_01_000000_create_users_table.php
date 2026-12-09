<?php

declare(strict_types=1);

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();

            $table->string('name', 120);
            $table->string('surname', 120)->nullable();
            $table->string('email', 180)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone', 20)->nullable();

            // Rola jako tekst, a nie typ wyliczeniowy bazy: dolozenie roli
            // w trakcie projektu ma byc zmiana w kodzie, nie migracja
            // przebudowujaca ograniczenie w PostgreSQL.
            $table->string('role', 20)->default(UserRole::Customer->value)->index();

            // Konto wylaczone nie moze sie zalogowac, ale jego zamowienia
            // zostaja w historii - dlatego flaga, a nie usuwanie rekordu.
            $table->boolean('is_active')->default(true)->index();

            $table->string('avatar_path')->nullable();

            // Saldo punktow trzymane obok historii w loyalty_transactions,
            // zeby lista zamowien nie musiala sumowac tysiecy wierszy.
            $table->unsignedInteger('loyalty_points')->default(0);

            // Sekret TOTP szyfrowany na poziomie modelu: sam zrzut bazy
            // nie wystarczy, zeby wygenerowac kod logowania.
            $table->text('totp_secret')->nullable();
            $table->boolean('totp_enabled')->default(false);
            $table->timestamp('totp_confirmed_at')->nullable();

            // Nieodebrane zamowienia. Po przekroczeniu progu klient traci
            // mozliwosc platnosci przy odbiorze.
            $table->unsignedSmallInteger('no_show_count')->default(0);

            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
