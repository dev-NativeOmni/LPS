#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

# Update Apache to listen on Render's dynamic $PORT
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure public storage symlink exists and runtime caches are warm
php artisan storage:link --no-interaction || true
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

exec apache2-foreground
