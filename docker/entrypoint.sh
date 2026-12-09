#!/usr/bin/env bash
# Prepares the app on every start; each step is a no-op when already done (PLANEJAMENTO.md §5.3).
set -euo pipefail
cd /app

[ -f .env ] || cp .env.example .env

composer install --no-interaction --prefer-dist --no-progress

grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

npm install --no-audit --no-fund
npm run build

php artisan migrate --force

[ -L public/storage ] || php artisan storage:link

exec "$@"
