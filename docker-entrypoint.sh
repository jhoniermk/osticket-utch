#!/bin/sh
set -e

if [ ! -f /app/include/ost-config.php ]; then
    sed \
        -e "s|__SECRET_SALT__|${SECRET_SALT}|g" \
        -e "s|__ADMIN_EMAIL__|${ADMIN_EMAIL}|g" \
        -e "s|__DBHOST__|${DBHOST}|g" \
        -e "s|__DBNAME__|${DBNAME}|g" \
        -e "s|__DBUSER__|${DBUSER}|g" \
        -e "s|__DBPASS__|${DBPASS}|g" \
        /app/include/ost-config.railway.php.template > /app/include/ost-config.php
    chown www-data:www-data /app/include/ost-config.php
fi

exec apache2-foreground
