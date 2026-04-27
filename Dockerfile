FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    unzip curl git zip \
    && docker-php-ext-install mysqli \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# copiar código
COPY src/ /var/www/html/

# CLAVE: arreglar permisos ANTES de composer
RUN chown -R www-data:www-data /var/www/html

RUN a2enmod rewrite
