FROM php:8.3-apache

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libicu-dev \
    libzip-dev \
    zip \
    unzip \
    default-mysql-client \
    libssl-dev \
    ca-certificates \
    cron \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install mysqli pdo_mysql \
    && docker-php-ext-configure intl \
    && docker-php-ext-install \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    intl \
    zip \
    opcache \
    sockets

# Configure PHP for production
RUN { \
    echo 'memory_limit = 512M'; \
    echo 'upload_max_filesize = 64M'; \
    echo 'post_max_size = 64M'; \
    echo 'max_execution_time = 300'; \
    echo 'opcache.enable = 1'; \
    echo 'opcache.memory_consumption = 256'; \
    echo 'opcache.max_accelerated_files = 20000'; \
    echo 'opcache.validate_timestamps = 0'; \
} > /usr/local/etc/php/conf.d/production.ini

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Enable Apache mod_rewrite
RUN a2enmod rewrite headers

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . .

# Install PHP dependencies
RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && composer dump-autoload --optimize --classmap-authoritative

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

# Configure Apache
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Update Apache ports.conf to use PORT environment variable
RUN sed -i 's/Listen 80/Listen ${PORT}/g' /etc/apache2/ports.conf

# Create crontab for Laravel scheduler
RUN echo '* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1' > /etc/crontab

# Install supercronic for cron jobs
RUN curl -fsSLO "https://github.com/aptible/supercronic/releases/download/v0.2.29/supercronic-linux-amd64" \
    && chmod +x supercronic-linux-amd64 \
    && mv supercronic-linux-amd64 /usr/local/bin/supercronic

# Create startup script
RUN echo '#!/bin/bash\nset -e\n\necho "==========================================="\necho "FactorialHub on Fly.io"\necho "==========================================="\necho ""\n\n# Setup storage permissions\necho "Setting up storage permissions..."\nchown -R www-data:www-data /var/www/html/storage\nchmod -R 775 /var/www/html/storage\necho "Storage permissions configured"\necho ""\n\n# Wait for database if needed\nif [ -n "$DB_PLATFORM_HOST" ]; then\n    echo "Waiting for database connection..."\n    until mysql -h"$DB_PLATFORM_HOST" -u"$DB_PLATFORM_USERNAME" -p"$DB_PLATFORM_PASSWORD" -e "SELECT 1" > /dev/null 2>&1; do\n        echo "Database not ready, waiting..."\n        sleep 2\n    done\n    echo "Database connection established!"\n    echo ""\n\n    # Run migrations\n    echo "Running platform database migrations..."\n    php artisan migrate --force --database=platform || echo "Platform migration note: may have already run"\n    echo ""\nfi\n\n# Start the appropriate process\nif [ "$1" = "worker" ]; then\n    echo "Starting queue worker..."\n    exec php artisan queue:work --sleep=3 --tries=3 --max-time=3600 --queue=sync,sync-critical,sync-low\nelif [ "$1" = "scheduler" ]; then\n    echo "Starting scheduler..."\n    exec supercronic /etc/crontab\nelse\n    echo "Starting Apache on port: $PORT"\n    exec apache2-foreground\nfi\n' > /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD curl -f http://localhost:${PORT}/api/health || exit 1

# Expose port
EXPOSE ${PORT}

# Start
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
