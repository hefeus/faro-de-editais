#!/bin/sh
# Runs on the droplet. The GitHub "deploy" workflow sends it through SSH.
set -eu

cd "${DEPLOY_PATH:-$HOME/faro}"

docker compose pull
docker compose run --rm app php artisan migrate --force
docker compose up -d --remove-orphans
docker image prune -f
