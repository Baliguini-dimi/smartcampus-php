# Public demo of SmartCampus: fictional data in SQLite, built into the image. Not meant for a real school.
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY vite.config.js ./
COPY resources resources
COPY app app
RUN npm run build

FROM php:8.4-apache-bookworm
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions gd intl opcache zip \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod rewrite headers deflate expires
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist
COPY . .
COPY --from=assets /app/public/build public/build

# The QR codes of the documents contain this address.
ARG APP_URL=https://smartcampus-demo.onrender.com
ENV APP_URL=$APP_URL \
    APP_NAME=SmartCampus \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_DEMO=true \
    TRUSTED_PROXIES=* \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/database/demo.sqlite \
    SESSION_DRIVER=file \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    MAIL_MAILER=log \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning

RUN mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && touch database/demo.sqlite \
    && APP_KEY=build-only-value-not-a-secret-32 php -d memory_limit=1G artisan migrate --seed --force

# Prepared here, because the free plan starts with a tenth of a processor.
# docker/start.sh replaces the placeholder.
RUN APP_KEY=SMARTCAMPUS_KEY php artisan config:cache \
    && php artisan route:cache \
    && php artisan view:cache \
    && chown -R www-data:www-data storage bootstrap/cache database

EXPOSE 80
CMD ["sh", "docker/start.sh"]
