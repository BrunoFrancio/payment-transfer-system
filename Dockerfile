FROM php:8.2-fpm-alpine

# Instalar dependências do sistema
RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    oniguruma-dev \
    postgresql-dev \
    mysql-client \
    mysql-dev \
    nodejs \
    npm \
    bash

# Instalar extensões PHP
RUN docker-php-ext-install \
    pdo \
    pdo_mysql \
    pdo_pgsql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip

# Instalar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configurar diretório de trabalho
WORKDIR /var/www/html

# Copiar arquivos de dependências
COPY composer.json composer.lock ./

# Instalar dependências PHP sem executar scripts (artisan ainda não existe)
RUN composer install --optimize-autoloader --no-interaction --prefer-dist --no-scripts

# Copiar código da aplicação
COPY . .

# Executar scripts do composer agora que todos os arquivos estão presentes
RUN composer dump-autoload --optimize && php artisan package:discover --ansi

# Configurar permissões
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R 755 /var/www/html/bootstrap/cache

# Expor porta
EXPOSE 9000

# Comando padrão (pode ser sobrescrito no docker-compose)
CMD ["php-fpm"]
