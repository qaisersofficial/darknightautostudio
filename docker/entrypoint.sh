#!/bin/sh
# Render's free plan has no release step, so migrations run when the container
# starts. If one fails, the container exits and the old version stays live.
set -e

php artisan migrate --force
php artisan db:seed --class=ContentSeeder --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize

exec "$@"
