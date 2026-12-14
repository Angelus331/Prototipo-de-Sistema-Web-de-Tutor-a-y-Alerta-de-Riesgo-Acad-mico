FROM php:8.3-cli

# Dependencias del sistema, PostgreSQL y Node.js 20 para Vite
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev curl gnupg \
    && docker-php-ext-install pdo pdo_pgsql zip \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

RUN composer install --no-dev --optimize-autoloader
RUN npm ci && npm run build

EXPOSE 8080

CMD sh -c "php artisan config:clear && php artisan migrate --force && php artisan db:seed --class=EscuelaProfesionalSeeder --force && php artisan db:seed --force && php artisan serve --host=0.0.0.0 --port=${PORT:-8080}"