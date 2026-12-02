#!/usr/bin/env bash
set -e

PREV_TAG="$1"
if [ -z "${PREV_TAG}" ]; then
    echo "Usage: $0 <tag_precedent>"
    exit 1
fi

export DOCKER_IMAGE="rabahdjouad/devflow-rdv-medicaux:${PREV_TAG}"

echo "Rollback vers ${DOCKER_IMAGE}..."
docker compose pull app || true
docker compose up -d --no-build app

sleep 4
if curl -sf "http://localhost:${APP_PORT:-8080}/health.php" > /dev/null; then
    echo "Rollback réussi vers ${PREV_TAG}."
else
    echo "Vérifiez les logs : docker compose logs app"
    exit 1
fi
