#!/bin/sh
set -eu
attempt=0
until php -r 'require "/var/www/html/src/core.php"; try { db()->query("SELECT 1"); } catch (Throwable) { exit(1); }'; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 24 ]; then
        echo 'SÁIKES: database unavailable after startup wait.' >&2
        exit 1
    fi
    sleep 2
done
php /var/www/html/bin/install-db.php
exec apache2-foreground
