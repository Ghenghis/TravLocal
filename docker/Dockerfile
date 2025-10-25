FROM php:8.4.14-apache

RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    zlib1g-dev \
    libzip-dev \
    libonig-dev \
    pkg-config \
    unzip \
    git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd mysqli zip mbstring \
    && a2enmod rewrite headers expires \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Apache DocumentRoot
ENV APACHE_DOCUMENT_ROOT=/var/www/html
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf &&         sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY docker/apache.conf /etc/apache2/conf-available/travianz.conf
RUN a2enconf travianz

# PHP settings suitable for development
ARG PHP_MODE=development
ENV PHP_MODE=${PHP_MODE}
COPY docker/php.ini /usr/local/etc/php/php.ini
COPY docker/php.production.ini /usr/local/etc/php/php.production.ini
RUN if [ "$PHP_MODE" = "production" ]; then cp /usr/local/etc/php/php.production.ini /usr/local/etc/php/php.ini; fi

WORKDIR /var/www/html
COPY . /var/www/html

# Permissions (adjust as needed)
RUN chown -R www-data:www-data /var/www/html && find /var/www/html -type d -exec chmod 755 {} \; && find /var/www/html -type f -exec chmod 644 {} \;

EXPOSE 80
CMD ["apache2-foreground"]
