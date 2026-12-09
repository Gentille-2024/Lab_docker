#!/bin/sh
# =========================================================
#  Automatic database backup
#  - one backup when the container starts, then every BACKUP_INTERVAL seconds (default: 1 day)
#  - files are saved to ./backups on your computer (sms_db-YYYY-MM-DD_HHMMSS.sql.gz)
#  - only the newest BACKUP_KEEP files are kept (default: 7)
# =========================================================
INTERVAL="${BACKUP_INTERVAL:-86400}"
KEEP="${BACKUP_KEEP:-7}"
DIR=/backups
mkdir -p "$DIR"

echo "Backup service started: every ${INTERVAL}s, keeping the newest ${KEEP} files in ${DIR}"

while true; do
    STAMP=$(date +%Y-%m-%d_%H%M%S)
    FILE="$DIR/${MYSQL_DATABASE}-${STAMP}.sql.gz"

    if mysqldump -h db -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" \
        --single-transaction --no-tablespaces --routines "$MYSQL_DATABASE" 2>/tmp/backup.err | gzip > "$FILE.tmp" \
        && [ -s "$FILE.tmp" ] && ! grep -qv "Using a password" /tmp/backup.err; then
        mv "$FILE.tmp" "$FILE"
        echo "$(date '+%Y-%m-%d %H:%M:%S')  backup saved: $(basename "$FILE") ($(du -h "$FILE" | cut -f1))"
    else
        rm -f "$FILE.tmp"
        echo "$(date '+%Y-%m-%d %H:%M:%S')  backup FAILED:"; cat /tmp/backup.err
    fi

    # Keep only the newest $KEEP backups
    ls -1t "$DIR"/*.sql.gz 2>/dev/null | tail -n +$((KEEP + 1)) | xargs -r rm -f

    sleep "$INTERVAL"
done
