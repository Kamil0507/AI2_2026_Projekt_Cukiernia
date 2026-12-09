#!/bin/bash
# Przygotowuje backend przy starcie kontenera: zaleznosci, klucz, baza, linki.
# Idempotentny - mozna uruchamiac wielokrotnie.
set -e

cd /var/www/html

if [ ! -f .env ]; then
    echo "[entrypoint] Tworze .env z .env.example"
    cp .env.example .env
fi

# Katalog vendor jest wolumenem nazwanym, wiec istnieje od razu, tylko pusty.
# Sprawdzamy autoloader, a nie sam katalog.
if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] Instaluje zaleznosci Composera"
    composer install --no-interaction --prefer-dist --no-progress
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    echo "[entrypoint] Generuje APP_KEY"
    php artisan key:generate --force
fi

echo "[entrypoint] Czekam na baze danych ${DB_HOST}:${DB_PORT}"
until php -r "exit(@fsockopen(getenv('DB_HOST'), (int) getenv('DB_PORT')) ? 0 : 1);"; do
    sleep 1
done

echo "[entrypoint] Migracje i dane startowe"
php artisan migrate --force --seed

# Obrazki zasobow leza w storage/app/public i musza byc widoczne pod /storage.
php artisan storage:link 2>/dev/null || true

chown -R www-data:www-data storage bootstrap/cache || true

echo "[entrypoint] Backend gotowy"
exec "$@"
