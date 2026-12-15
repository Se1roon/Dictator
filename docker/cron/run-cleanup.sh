#!/bin/sh
# Started by crond (as root): runs the cleanup job as www-data, the user PHP-FPM runs as, with the
# app's settings. Its output goes to the container log: docker compose logs cron
. /run/dictator/env
exec su -s /bin/sh www-data -c 'cd /dictator && php bin/cleanup.php' >> /proc/1/fd/1 2>&1
