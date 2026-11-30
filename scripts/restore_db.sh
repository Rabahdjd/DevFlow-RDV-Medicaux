#!/usr/bin/env bash
set -e

BACKUP_FILE="$1"
if [ -z "${BACKUP_FILE}" ] || [ ! -f "${BACKUP_FILE}" ]; then
    echo "Usage: $0 <fichier_sauvegarde.sql.gz>"
    exit 1
fi

if [ -f .env ]; then
    export $(grep -v '^#' .env | xargs)
fi

DB_HOST="${DB_HOST:-db}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_NAME:-cabinet_medical}"
DB_USER="${DB_USER:-cabinet_user}"
DB_PASSWORD="${DB_PASSWORD:-cabinet_pass}"

echo "Restauration depuis ${BACKUP_FILE}..."
if command -v docker >/dev/null 2>&1 && docker ps --format '{{.Names}}' | grep -q 'devflow_db'; then
    gunzip -c "${BACKUP_FILE}" | docker exec -i devflow_db mysql -u"${DB_USER}" -p"${DB_PASSWORD}" "${DB_NAME}"
else
    gunzip -c "${BACKUP_FILE}" | mysql -h"${DB_HOST}" -P"${DB_PORT}" -u"${DB_USER}" -p"${DB_PASSWORD}" "${DB_NAME}"
fi
echo "Restauration terminée."
