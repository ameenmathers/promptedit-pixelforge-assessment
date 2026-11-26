#!/usr/bin/env bash
set -euo pipefail

# Forge runs this from an isolated site's checkout, never a shared banking app.
cd "${FORGE_SITE_PATH:?Forge must provide this site's checkout path}"
git pull origin "${FORGE_SITE_BRANCH:-main}"
${FORGE_COMPOSER:-composer} install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build
${FORGE_PHP:-php} artisan migrate --force
${FORGE_PHP:-php} artisan optimize
${FORGE_PHP:-php} artisan queue:restart

# Use Forge's own per-site FPM reload / zero-downtime release controls.
# Do not restart unrelated servers, workers, or applications.
