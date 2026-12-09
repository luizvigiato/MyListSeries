#!/usr/bin/env bash
# Infrastructure smoke test (docs/TESTES.md §2). Run on the host with the containers up.
set -uo pipefail
cd "$(dirname "$0")/.."

fail() { echo "❌ $1"; exit 1; }
ok() { echo "✅ $1"; }

# S1 — containers healthy
for svc in app pgsql mailpit; do
  status=$(docker inspect -f '{{.State.Health.Status}}' "$(docker compose ps -q "$svc")" 2>/dev/null)
  [ "$status" = "healthy" ] || fail "S1 $svc is '${status:-not running}', expected healthy"
done
ok "S1 app, pgsql and mailpit are healthy"

# S2–S4 — HTTP endpoints
check_http() { # id url
  code=$(curl -s -o /dev/null -w '%{http_code}' "$2")
  [ "$code" = "200" ] || fail "$1 $2 returned $code, expected 200"
  ok "$1 $2 → 200"
}
check_http S2 http://localhost:8000/up
check_http S3 http://localhost:8000/login
check_http S4 http://localhost:8025

php() { docker compose exec -T app php -r "$1"; }

# S5 — PHP extensions
for ext in pdo_pgsql pdo_sqlite gd; do
  [ "$(php "echo extension_loaded('$ext') ? 1 : 0;")" = "1" ] || fail "S5 PHP extension $ext missing"
done
[ "$(php "echo gd_info()['WebP Support'] ? 1 : 0;")" = "1" ] || fail "S5 GD without WebP support"
ok "S5 pdo_pgsql, pdo_sqlite and gd (WebP) loaded"

# S6 — upload limits
[ "$(php "echo ini_get('upload_max_filesize');")" = "6M" ] || fail "S6 upload_max_filesize is not 6M"
[ "$(php "echo ini_get('post_max_size');")" = "8M" ] || fail "S6 post_max_size is not 8M"
ok "S6 upload_max_filesize=6M, post_max_size=8M"

# S7 — files owned by the host user, not root
for path in vendor node_modules storage; do
  [ "$(stat -c %u "$path")" = "$(id -u)" ] || fail "S7 $path is not owned by $(id -un)"
done
ok "S7 vendor, node_modules and storage owned by $(id -un)"

echo "🎉 Smoke test passed"
