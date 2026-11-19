#!/bin/sh

set -e

# The source tree is bind-mounted from the host, so the directories Laravel
# writes to keep the ownership of the host user. php-fpm runs as www-data,
# therefore they are made group/other writable before the first request.
mkdir -p \
    storage/app/public \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chmod -R a+rwX storage bootstrap/cache

exec "$@"
