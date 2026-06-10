FROM php:8.3-fpm

# Outils système et bibliothèques nécessaires à la compilation des extensions PHP
RUN apt-get update && apt-get install -y \
    curl \
    unzip \
    git \
    libicu-dev \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Extensions PHP requises par Symfony et Doctrine (connexion MySQL)
RUN docker-php-ext-install pdo pdo_mysql intl zip opcache

# Installer Composer (copié depuis l'image officielle)
COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html
