#!/usr/bin/env bash
set -e

TAG="${1:-v1.0}"
export DOCKER_IMAGE="rabahdjouad/devflow-rdv-medicaux:${TAG}"

echo "Déploiement de ${DOCKER_IMAGE}..."
if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

docker compose pull app || true
docker compose up -d --remove-orphans

for i in $(seq 1 15); do
    if curl -sf "http://localhost:${APP_PORT:-8080}/health.php" > /dev/null; then
        echo "Déploiement réussi (version ${TAG})."
        exit 0
    fi
    sleep 2
done

echo "Erreur : healthcheck indisponible."
exit 1
