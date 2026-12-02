FROM php:8.4-fpm-alpine

# Системные пакеты
RUN apk update && apk add oniguruma-dev libzip libzip-dev curl-dev freetype-dev \
    libjpeg-turbo-dev libwebp-dev libwebp-tools \
    && apk add autoconf g++ make zip curl \
    && apk add --update linux-headers

# PHP расширения
RUN set -ex \
    && pecl install xdebug && docker-php-ext-enable xdebug \
    && apk add --no-cache --virtual .phpize-deps $PHPIZE_DEPS \
    #imagemagick-dev \
    libtool \
    && export CFLAGS="$PHP_CFLAGS" CPPFLAGS="$PHP_CPPFLAGS" LDFLAGS="$PHP_LDFLAGS" \
#    && pecl install imagick \
#    && docker-php-ext-enable imagick \
#    && apk add --no-cache --virtual .imagick-runtime-deps imagemagick \
    && apk del .phpize-deps \
    && docker-php-ext-install pdo_mysql mbstring zip exif pcntl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) gd \
    && apk add gmp-dev && docker-php-ext-install gmp \
    && apk add --no-cache openssh-client git

RUN mv $PHP_INI_DIR/php.ini-development $PHP_INI_DIR/php.ini

ENV COMPOSER_ALLOW_SUPERUSER 1

ADD ./php.ini /usr/local/etc/php/php.ini
ADD ./openssl.cnf /etc/ssl/openssl.cnf

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/bin --filename=composer --quiet \
    && rm -rf /root/.composer/cache

WORKDIR /var/www

USER root
RUN echo "phpuser:x:1000:1000:" >> /etc/groups
RUN echo "phpuser:x:1000:1000:phpuser,,,:/home/phpuser:/bin/false" >> /etc/passwd


USER 1000:82
