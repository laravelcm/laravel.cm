# syntax=docker/dockerfile:1
ARG NODE_VERSION=24

#---------------------------------
# Base Image
#---------------------------------
FROM serversideup/php:8.5-frankenphp-bookworm@sha256:0e3a63d81cb4e6381368cad2423abcc9d42f6e0252c539b11345eee7aee0df0f AS base

ENV HEALTHCHECK_PATH="/up"

USER root

RUN install-php-extensions intl gd exif

USER www-data

#---------------------------------
# Composer Build
#---------------------------------
FROM base AS composer

WORKDIR /var/www/html

# Copy only composer files first for better caching
COPY --chown=www-data:www-data composer.json composer.lock* ./

# Copy app-modules directory (required for path dependencies in composer.json)
COPY --chown=www-data:www-data app-modules/ ./app-modules/

# Configure composer cache directory
RUN --mount=type=cache,target=/tmp/.composer-cache,uid=33,gid=33 \
    composer config cache-dir /tmp/.composer-cache

# Install dependencies; private registry credentials are passed as build secrets
# (never written to a layer) and validated before composer runs
RUN --mount=type=cache,target=/tmp/.composer-cache,uid=33,gid=33 \
    --mount=type=secret,id=FLUX_USERNAME,env=FLUX_USERNAME \
    --mount=type=secret,id=FLUX_LICENSE_KEY,env=FLUX_LICENSE_KEY \
    --mount=type=secret,id=PURELINE_USERNAME,env=PURELINE_USERNAME \
    --mount=type=secret,id=PURELINE_LICENSE_KEY,env=PURELINE_LICENSE_KEY \
    if [ -z "$FLUX_USERNAME" ] || [ -z "$FLUX_LICENSE_KEY" ]; then \
        echo "ERROR: FLUX_USERNAME and FLUX_LICENSE_KEY build secrets are required" >&2; \
        exit 1; \
    fi \
    && if [ -z "$PURELINE_USERNAME" ] || [ -z "$PURELINE_LICENSE_KEY" ]; then \
        echo "ERROR: PURELINE_USERNAME and PURELINE_LICENSE_KEY build secrets are required" >&2; \
        exit 1; \
    fi \
    && export COMPOSER_AUTH="{\"http-basic\":{\"composer.fluxui.dev\":{\"username\":\"$FLUX_USERNAME\",\"password\":\"$FLUX_LICENSE_KEY\"},\"pureline.composer.sh\":{\"username\":\"$PURELINE_USERNAME\",\"password\":\"$PURELINE_LICENSE_KEY\"}}}" \
    && composer install --no-dev --no-interaction --no-scripts --prefer-dist --no-autoloader

# Copy application code (needed for autoloader generation)
COPY --chown=www-data:www-data . .

# Generate optimized autoloader
RUN --mount=type=cache,target=/tmp/.composer-cache,uid=33,gid=33 \
    composer dump-autoload --classmap-authoritative --no-dev --optimize

#---------------------------------
# Assets Build
#---------------------------------
FROM node:${NODE_VERSION}-slim AS frontend

WORKDIR /app

# Copy package files first for better caching
COPY package*.json *.config.js ./

# Install dependencies with npm cache mount
RUN --mount=type=cache,target=/root/.npm \
    npm ci --prefer-offline --no-audit

# Copy application files needed for build
COPY app/ ./app
COPY public/ ./public
COPY resources/ ./resources
COPY app-modules/ ./app-modules
COPY --from=composer /var/www/html/vendor ./vendor

# Build assets
RUN npm run build

#---------------------------------
# Production Image
#---------------------------------
FROM base

ENV \
    AUTORUN_ENABLED=true \
    SSL_MODE=off \
    PHP_OPCACHE_ENABLE=1 \
    PHP_MEMORY_LIMIT=512M \
    TRUSTED_PROXY=off

# Copy only necessary files from composer stage
COPY --from=composer --chown=www-data:www-data /var/www/html/public/css ./public/css
COPY --from=composer --chown=www-data:www-data /var/www/html/public/js ./public/js
COPY --from=composer --chown=www-data:www-data /var/www/html/public/fonts ./public/fonts
COPY --from=composer --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY --from=composer --chown=www-data:www-data /var/www/html/bootstrap/cache ./bootstrap/cache

# Copy built assets from frontend stage
COPY --from=frontend --chown=www-data:www-data /app/public/build ./public/build

# Copy application code (excludes dev files via .dockerignore)
COPY --chown=www-data:www-data . /var/www/html

# Start Octane with FrankenPHP
RUN php artisan octane:install --server=frankenphp -n
