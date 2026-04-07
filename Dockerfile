FROM php:8.2-cli-alpine

RUN apk add --no-cache bash git unzip libzip-dev \
    && docker-php-ext-install zip

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

CMD ["bash", "-lc", "composer install && vendor/bin/phpunit"]

