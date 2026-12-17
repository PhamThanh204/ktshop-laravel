FROM php:8.3-apache-bookworm

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    COMPOSER_ALLOW_SUPERUSER=1 \
    PORT=8080

# Cài thư viện hệ thống, chứng chỉ CA chuẩn (TLS cho TiDB/Aiven MySQL, Google OAuth, PayOS) và PHP extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        unzip \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
    && update-ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        mysqli \
        opcache \
        pdo_mysql \
        zip \
    && a2enmod rewrite headers expires deflate \
    && rm -rf /var/lib/apt/lists/*

# Cấu hình PHP & OPcache cho production
RUN { \
    echo "memory_limit=256M"; \
    echo "upload_max_filesize=20M"; \
    echo "post_max_size=24M"; \
    echo "max_execution_time=60"; \
    echo "expose_php=Off"; \
    echo "curl.cainfo=/etc/ssl/certs/ca-certificates.crt"; \
    echo "openssl.cafile=/etc/ssl/certs/ca-certificates.crt"; \
    echo "opcache.enable=1"; \
    echo "opcache.memory_consumption=128"; \
    echo "opcache.interned_strings_buffer=16"; \
    echo "opcache.max_accelerated_files=10000"; \
    echo "opcache.validate_timestamps=0"; \
} > /usr/local/etc/php/conf.d/ktshop.ini

# Trỏ Apache DocumentRoot vào /var/www/html/public và bật AllowOverride All cho Laravel .htaccess
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && { \
        echo '<Directory /var/www/html/public>'; \
        echo '    Options -Indexes +FollowSymLinks'; \
        echo '    AllowOverride All'; \
        echo '    Require all granted'; \
        echo '</Directory>'; \
        echo 'ServerName localhost'; \
    } > /etc/apache2/conf-available/ktshop.conf \
    && a2enconf ktshop

# Cài Composer 2 chính thức
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Cài vendor trước để tận dụng Docker build cache
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Copy mã nguồn ứng dụng
COPY . .

# Hoàn tất autoloader tối ưu & chuẩn bị thư mục storage/cache
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Script khởi động lắng nghe $PORT động của Vercel Container Runtime (chuẩn hóa LF)
COPY docker/start.sh /usr/local/bin/ktshop-start.sh
RUN sed -i 's/\r$//' /usr/local/bin/ktshop-start.sh \
    && chmod +x /usr/local/bin/ktshop-start.sh

EXPOSE 8080

CMD ["/usr/local/bin/ktshop-start.sh"]
