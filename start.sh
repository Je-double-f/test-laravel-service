#!/bin/sh
set -eu
# All three processes belong to the same local Laravel service.
su -s /bin/sh www-data -c 'php artisan migrate --force'
su -s /bin/sh www-data -c 'exec php artisan schedule:work' &
exec apache2-foreground
