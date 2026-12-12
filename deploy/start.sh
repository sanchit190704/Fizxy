#!/bin/sh
set -eu
install -d -o www-data -g www-data -m 0750 /var/www/html/uploads
attempt=1
until php /var/www/html/deploy/init-admin.php; do
    if [ "$attempt" -ge 45 ]; then
        echo "Database or admin initialization did not become ready." >&2
        exit 1
    fi
    attempt=$((attempt + 1))
    sleep 3
done
exec apache2-foreground
