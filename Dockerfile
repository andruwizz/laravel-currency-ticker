FROM php:8.5-fpm

# Arguments for matching host user/group IDs (avoids root-owned files on Linux)
ARG UID=1000
ARG GID=1000

# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    zip \
    unzip \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libpq-dev \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions commonly required by Laravel
RUN docker-php-ext-install \
    pdo_mysql \
    pdo_pgsql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip

# Install Redis & Xdebug extensions (useful for local debugging)
RUN pecl install redis xdebug \
    && docker-php-ext-enable redis xdebug

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install Node.js & pnpm (via Corepack) for Vite / frontend assets
ENV COREPACK_HOME=/usr/local/share/corepack
ENV COREPACK_ENABLE_DOWNLOAD_PROMPT=0
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && corepack enable \
    && corepack prepare pnpm@latest --activate \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Create a non-root user matching your host UID/GID
RUN groupadd -g ${GID} laravel \
    && useradd -u ${UID} -g laravel -m -s /bin/bash laravel \
    && chown -R laravel:laravel "${COREPACK_HOME}"

WORKDIR /var/www/html

USER laravel

EXPOSE 9000
CMD ["php-fpm"]