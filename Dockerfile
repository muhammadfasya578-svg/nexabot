FROM php:8.4-cli

RUN apt-get update && apt-get install -y \
    libmariadb-dev \
    libzip-dev \
    nodejs \
    npm \
    nginx \
    && docker-php-ext-install pdo pdo_mysql zip

WORKDIR /var/www/html

COPY . .

RUN curl -sS https://getcomposer.org/installer | php \
    && mv composer.phar /usr/local/bin/composer \
    && composer install --no-dev --optimize-autoloader

RUN npm install && npm run build

RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

CMD service nginx start && php-fpm