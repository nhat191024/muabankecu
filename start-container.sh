#!/bin/bash
#
# Container start for Coolify (Railpack, FrankenPHP image).
# Railpack copies this file to /start-container.sh in place of its own Laravel
# script. It prepares the app, then runs the web server. The site has no queued
# jobs and no scheduled tasks, so no worker runs beside it.
#
# Railpack renders this file as a Go template: never write two opening braces
# in a row here.

set -e

cd /app

echo "Checking PHP extensions ..."
for extension in exif gd intl pdo_mysql zip; do
    if ! php -r "exit(extension_loaded('${extension}') ? 0 : 1);"; then
        echo "Missing PHP extension: ${extension} (see steps.extensions in railpack.json)" >&2
        exit 1
    fi
done

echo "Writing PHP settings ..."
# Images are resized while the admin saves, which takes memory and time.
cat > /usr/local/etc/php/conf.d/zz-app.ini <<'INI'
memory_limit = 512M
max_execution_time = 120
upload_max_filesize = 16M
post_max_size = 64M
max_input_vars = 5000
opcache.enable = 1
opcache.memory_consumption = 256
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 30000
opcache.validate_timestamps = 0
INI

# The image was built with `php artisan config:cache`, which holds the build
# environment. Drop it so migrations read the Coolify variables.
php artisan config:clear

if [ "${RAILPACK_SKIP_MIGRATIONS:-false}" != "true" ]; then
    echo "Running migrations ..."
    php artisan migrate --force
fi

php artisan storage:link
php artisan optimize

echo "Starting web server ..."
exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile 2>&1
