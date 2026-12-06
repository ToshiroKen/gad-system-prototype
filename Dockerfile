FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev \
    zlib1g-dev \
    && docker-php-ext-install pdo_mysql mysqli zip opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Configure PHP upload limits for standardized Excel files
RUN { \
    echo "upload_max_filesize = 12M"; \
    echo "post_max_size = 14M"; \
    echo "memory_limit = 256M"; \
    echo "date.timezone = Asia/Manila"; \
    } > /usr/local/etc/php/conf.d/gad-uploads.ini

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p /var/www/html/storage/uploads /var/www/html/storage/backups \
    && chown -R www-data:www-data /var/www/html/storage

EXPOSE 80
