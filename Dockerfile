FROM php:8.2-cli

# libpq-dev es requerido para poder compilar la extensión pdo_pgsql
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . .

EXPOSE 10000

# 1) Crea las tablas (y siembra datos de demo si aplica)
# 2) Levanta el servidor embebido de PHP sirviendo la carpeta /public
CMD ["sh", "-c", "php migrate.php && php -S 0.0.0.0:${PORT:-10000} -t public"]
