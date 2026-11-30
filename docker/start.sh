#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's assigned $PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Ensure uploads directory exists and is writable by Apache
mkdir -p /var/www/html/uploads/avatars
chown -R www-data:www-data /var/www/html/uploads

# Initialize PostgreSQL tables & seed data once if database is empty
php /var/www/html/docker/init_db.php || true

# Start Apache in foreground
exec apache2-foreground
