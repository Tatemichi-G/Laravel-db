FROM php:8.5-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install -j2 pdo_pgsql pcntl \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

ENV PHP_CLI_SERVER_WORKERS=4

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
