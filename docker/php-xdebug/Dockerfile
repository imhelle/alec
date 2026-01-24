FROM php:8.1-fpm

# every RUN creates a new layer, so join the commands if possible
RUN apt-get update && apt-get install -y \
        curl \
        wget \
        git \
        libzip-dev \
        zip \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libmcrypt-dev \
    && docker-php-ext-install -j$(nproc) mysqli pdo_mysql gd zip


RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

RUN pecl install xdebug && docker-php-ext-enable xdebug
RUN echo "xdebug.mode=develop,debug\nxdebug.start_with_request=yes" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

# add our php.ini
# ADD php.ini /usr/local/etc/php/conf.d/40-custom.ini

# PHP workdir
WORKDIR /var/www

# Run the container
# The main purpose of a CMD is to provide defaults for an executing container. These defaults can include an executable,
# or they can omit the executable, in which case you must specify an ENTRYPOINT instruction as well.
CMD ["php-fpm"]
