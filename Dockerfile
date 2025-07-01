FROM php:8.2-fpm

# Set working directory
WORKDIR /var/www/html/ai-agent-crm-backend.aisapiens.online

# Install dependencies
RUN apt-get update && apt-get install -y \
    build-essential \
    libpng-dev \
    libzip-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    zip \
    unzip \
    git \
    curl \
    libonig-dev \
    nginx \
    netcat-openbsd \
    supervisor \
    cron \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install bcmath pdo_mysql mbstring zip exif pcntl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd

# Install Node.js and npm for Vite
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get update && apt-get install -y nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configure Nginx
COPY docker/nginx/default.conf /etc/nginx/sites-available/default
RUN mkdir -p /var/log/nginx \
    && touch /var/log/nginx/ai-agent-crm-backend.aisapiens.online.access.log \
    && touch /var/log/nginx/ai-agent-crm-backend.aisapiens.online.error.log \
    && chown -R www-data:www-data /var/log/nginx

# Add logrotate configuration
COPY docker/logrotate/nginx /etc/logrotate.d/nginx


# Copy Docker helper scripts
COPY docker/scripts/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
COPY docker/scripts/wait-for-it.sh /usr/local/bin/wait-for-it.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh /usr/local/bin/wait-for-it.sh

# Copy Supervisor configuration
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf


# Add custom PHP config
COPY docker/php/custom.ini /usr/local/etc/php/conf.d/custom.ini
RUN ls -l /usr/local/etc/php/conf.d/

# Set proper permissions for storage and bootstrap folders
RUN mkdir -p /var/www/html/ai-agent-crm-backend.aisapiens.online/storage/logs \
    && mkdir -p /var/www/html/ai-agent-crm-backend.aisapiens.online/storage/framework/cache \
    && mkdir -p /var/www/html/ai-agent-crm-backend.aisapiens.online/storage/framework/sessions \
    && mkdir -p /var/www/html/ai-agent-crm-backend.aisapiens.online/storage/framework/views \
    && mkdir -p /var/www/html/ai-agent-crm-backend.aisapiens.online/bootstrap/cache \
    && chown -R www-data:www-data /var/www/html/ai-agent-crm-backend.aisapiens.online \
    && chmod -R 775 /var/www/html/ai-agent-crm-backend.aisapiens.online/storage \
    && chmod -R 775 /var/www/html/ai-agent-crm-backend.aisapiens.online/bootstrap/cache

# Expose port 80
EXPOSE 80

# Start via entrypoint script
ENTRYPOINT ["docker-entrypoint.sh"]