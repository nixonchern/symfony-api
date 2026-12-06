FROM php:8.4-fpm-alpine

# Установка системных зависимостей и расширений PHP
RUN apk add --no-cache \
    git \
    unzip \
    libpq-dev \
    && docker-php-ext-install pdo

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Создание рабочей директории
WORKDIR /var/www/html

# Копируем файлы проекта (если они есть) или оставляем пустым для установки
# В данном случае мы монтируем папку app через volume в docker-compose