FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev \
    ca-certificates \
  && docker-php-ext-install pdo_mysql mysqli pdo_sqlite \
  && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /var/www/html/database /var/www/html/data \
  && chmod -R 775 /var/www/html/database /var/www/html/data

EXPOSE 8000

CMD ["sh", "-c", "php database/init_sqlite.php && exec php -S 0.0.0.0:${PORT:-8000} -t /var/www/html /var/www/html/router.php"]
