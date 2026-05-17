#!/bin/bash

if [ -f "/var/www/.env.docker" ]; then
    echo "Loading .env.docker as .env..."
    cp /var/www/.env.docker /var/www/.env
fi

# Clear and cache configs
php artisan config:clear
php artisan cache:clear

exec "$@"
