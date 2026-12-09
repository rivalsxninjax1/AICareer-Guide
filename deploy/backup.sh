#!/usr/bin/env bash
# Nightly database backup, keeps 14 days. Copy the files off the server now and then!
set -euo pipefail
APP_DIR=/var/www/aicareer-guide
DEST=/var/backups/aicareer-guide
mkdir -p "$DEST" && chmod 700 "$DEST"
get() { grep -E "^$1=" "$APP_DIR/.env" | cut -d= -f2- | tr -d '"'; }
MYSQL_PWD="$(get DB_PASS)" mysqldump --single-transaction --routines -u "$(get DB_USER)" "$(get DB_NAME)" \
  | gzip > "$DEST/db-$(date +%F).sql.gz"
find "$DEST" -name 'db-*.sql.gz' -mtime +14 -delete
echo "$(date -Is) backup ok"
