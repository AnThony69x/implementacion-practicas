# syntax=docker/dockerfile:1

# Etapa 1 (dependencias): imagen con Composer; no llega entera a la imagen final.
FROM composer:2 AS vendor

WORKDIR /app

# Primero solo los manifiestos: la capa de dependencias se reutiliza mientras no cambien.
COPY composer.json composer.lock ./
# --no-dev deja fuera PHPUnit, Pint y demas herramientas de desarrollo.
# ext-bcmath (la exige php-amqplib) no existe en composer:2; se instala en la etapa 2, donde se ejecuta.
RUN composer install \
    --no-dev \
    --ignore-platform-req=ext-bcmath \
    --no-scripts \
    --prefer-dist \
    --no-interaction \
    --no-progress

# Codigo de la API. .dockerignore impide que entren .env, credenciales, vendor local y pruebas.
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-interaction


# Etapa 2 (ejecucion): PHP CLI con las extensiones que usa el proyecto.
# La guia propone 8.3; se usa 8.4, que cumple el requisito "php ^8.3" de composer.json.
FROM php:8.4-cli-bookworm AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev \
        libicu-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j$(nproc) pdo_pgsql pgsql intl zip bcmath sockets opcache \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# Limites de subida de archivos de la API.
RUN printf 'upload_max_filesize=6M\npost_max_size=8M\n' > /usr/local/etc/php/conf.d/nexocommerce-uploads.ini
# Se copia el codigo ya con vendor/ desde la etapa 1.
COPY --from=vendor /app /app
# Script de arranque; storage/ y bootstrap/cache deben ser escribibles por el usuario sin privilegios.
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/app/multimedia storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Puerto interno del contenedor. EXPOSE solo lo documenta: se publica con docker run -p anfitrion:8000.
ENV PORT=8000
EXPOSE 8000

# El proceso no corre como root.
USER www-data

# Las variables (APP_KEY, base de datos...) no se hornean en la imagen: llegan con --env-file al arrancar.
# entrypoint.sh ejecuta "php artisan serve", valido para laboratorio; en produccion haria falta php-fpm con Nginx o similar.
ENTRYPOINT ["entrypoint.sh"]
