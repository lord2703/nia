#!/bin/bash
# Starts the app on Railway. Railway's builder (Railpack) uses this file instead of its own Laravel start script.
# Migrations run here, not during the build, because the private database can only be reached once the service runs.
set -e

php artisan migrate --force
php artisan storage:link --force
php artisan optimize:clear
php artisan optimize

# The scheduled jobs in routes/console.php. They contact the database every minute, which keeps a service
# on Railway's Free plan from sleeping and uses up its monthly credit, so they only run when asked for.
if [ "$RUN_SCHEDULER" = "true" ]; then
    php artisan schedule:work &
fi

exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile
