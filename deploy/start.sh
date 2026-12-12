#!/bin/sh
set -eu
if [ "${FIXZY_DEMO_MODE:-}" = "1" ]; then
    sed -i 's@DocumentRoot /var/www/html@DocumentRoot /var/www/html/demo@' /etc/apache2/sites-enabled/000-default.conf
    printf '%s\n' 'Alias /assets/ /var/www/html/assets/' > /etc/apache2/conf-enabled/fixzy-demo.conf
    exec apache2-foreground
fi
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
