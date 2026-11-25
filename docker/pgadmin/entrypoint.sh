#!/bin/sh
# Registers the Dictator database in pgAdmin (connection details from .env), then starts
# pgAdmin as usual. pgAdmin imports the file only on its first start, so a password you
# save in pgAdmin is kept across restarts.
set -e

cat > /tmp/servers.json <<EOF
{
    "Servers": {
        "1": {
            "Name": "Dictator",
            "Group": "Servers",
            "Host": "db",
            "Port": 5432,
            "MaintenanceDB": "${POSTGRES_DB}",
            "Username": "${POSTGRES_USER}",
            "SSLMode": "prefer"
        }
    }
}
EOF

export PGADMIN_SERVER_JSON_FILE=/tmp/servers.json

exec /entrypoint.sh
