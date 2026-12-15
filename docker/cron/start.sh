#!/bin/sh
# Entry point of the cron container: installs the schedule and runs crond in the foreground.
set -eu

# Cron starts jobs with an almost empty environment, so the app's settings (database, mail)
# are saved for them here. Only the app's own variables; readable by root and www-data only.
mkdir -p /run/dictator
export -p | grep -E '^export (APP|DB|SMTP|MAIL)_[A-Z_]*=' > /run/dictator/env
chown root:www-data /run/dictator/env
chmod 640 /run/dictator/env

schedule="${CLEANUP_SCHEDULE:-15 3 * * *}"

# The five time fields only: digits, * , - / and spaces (anything else would end up in a command line)
if ! printf '%s' "$schedule" | grep -Eq '^[0-9*,/-]+( [0-9*,/-]+){4}$'; then
    echo "CLEANUP_SCHEDULE must be five cron fields, e.g. \"15 3 * * *\" (got: $schedule)" >&2
    exit 1
fi

sed "s|^CLEANUP_SCHEDULE |$schedule |" /dictator/docker/cron/crontab > /etc/crontabs/root
echo "cron: cleanup scheduled at \"$schedule\" (UTC)"

# -f foreground (the container's main process), -l 6: log only job starts and problems
exec crond -f -l 6
