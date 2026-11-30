# THIS IS THE MULTI-STAGE DOCKERFILE
# STAGE 1: Builder
# Use Composer image to install dependencies in an isolated build stage
FROM composer:2 AS builder

WORKDIR /app
COPY . .

# Install production dependencies without dev packages
RUN composer install --no-dev --optimize-autoloader --ignore-platform-reqs


# STAGE 2: Run time
# Use lightweight Alpine-based PHP 8.2 image for final runtime
FROM php:8.2-cli-alpine

# Install runtime libraries and temporary build tools ($PHPIZE_DEPS) to compile Redis,
# then remove build tools immediately to keep the final image minimal
RUN apk add --no-cache libzip-dev \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

WORKDIR /var/www/html

# Copy only the application code and installed vendor folder from Stage 1
COPY --from=builder /app /var/www/html

# Set write permissions for Laravel storage and cache directories
RUN chmod -R 775 storage bootstrap/cache

# Expose port 8000 and start the Laravel server
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]