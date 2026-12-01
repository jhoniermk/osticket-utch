FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
        libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
        libonig-dev libicu-dev libxml2-dev libcurl4-openssl-dev unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install mysqli pdo_mysql mbstring gd zip xml curl intl fileinfo \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY . /app

RUN cp apache.conf /etc/apache2/sites-enabled/000-default.conf \
    && mkdir -p attachments \
    && chown -R www-data:www-data /app \
    && chmod -R 755 /app \
    && chmod +x docker-entrypoint.sh

EXPOSE 80
ENTRYPOINT ["./docker-entrypoint.sh"]
