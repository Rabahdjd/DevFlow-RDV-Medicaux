#!/usr/bin/env bash
set -e

if [ -f .env ]; then
    export $(grep -v '^#' .env | xargs)
fi

DB_HOST="${DB_HOST:-db}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_NAME:-cabinet_medical}"
DB_USER="${DB_USER:-cabinet_user}"
DB_PASSWORD="${DB_PASSWORD:-cabinet_pass}"

BACKUP_DIR="${BACKUP_DIR:-./backups}"
mkdir -p "${BACKUP_DIR}"

DATE=$(date +"%Y%m%d_%H%M%S")
FILENAME="${BACKUP_DIR}/backup_${DB_NAME}_${DATE}.sql.gz"

echo "Sauvegarde de ${DB_NAME}..."
if command -v docker >/dev/null 2>&1 && docker ps --format '{{.Names}}' | grep -q 'devflow_db'; then
    docker exec devflow_db mysqldump --no-tablespaces -u"${DB_USER}" -p"${DB_PASSWORD}" "${DB_NAME}" | gzip > "${FILENAME}"
else
    mysqldump --no-tablespaces -h"${DB_HOST}" -P"${DB_PORT}" -u"${DB_USER}" -p"${DB_PASSWORD}" "${DB_NAME}" | gzip > "${FILENAME}"
fi

echo "Sauvegarde terminée : ${FILENAME}"
find "${BACKUP_DIR}" -type f -name "backup_${DB_NAME}_*.sql.gz" -mtime +7 -delete
