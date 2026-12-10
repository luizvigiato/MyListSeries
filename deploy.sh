#!/usr/bin/env bash
# Deploys My List Series on a server WITHOUT Docker (PHP + PostgreSQL + Node for the build).
# First time: creates .env (asks the questions below). Later runs: git pull && ./deploy.sh
#
# Every question can come from an environment variable instead (no prompt), e.g.
#   APP_URL=https://series.example.com DB_PASSWORD=secret ./deploy.sh
set -euo pipefail
cd "$(dirname "$0")"

fail() { echo "❌ $1" >&2; exit 1; }
ok() { echo "✅ $1"; }
warn() { echo "⚠️  $1"; }

# ---------------------------------------------------------------- requirements
command -v php >/dev/null || fail "PHP not found (needs 8.4.1+)"
php -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);' || fail "PHP $(php -r 'echo PHP_VERSION;') is too old (needs 8.4.1+)"

missing=""
for ext in pdo_pgsql gd exif intl mbstring bcmath zip fileinfo curl openssl xml dom tokenizer ctype; do
  php -r "exit(extension_loaded('$ext') ? 0 : 1);" || missing="$missing $ext"
done
[ -z "$missing" ] || fail "missing PHP extensions:$missing"
php -r "exit(gd_info()['WebP Support'] ? 0 : 1);" || fail "PHP gd was built without WebP support"

command -v composer >/dev/null || fail "Composer not found (https://getcomposer.org/download/)"
command -v node >/dev/null || fail "Node.js not found (needs 22.18+ or 24.11+; only used to build the frontend)"
node -e 'const [a,b]=process.versions.node.split(".").map(Number); process.exit(a>=26||(a===24&&b>=11)||(a===22&&b>=18)?0:1)' \
  || fail "Node $(node -v) is too old (needs 22.18+ or 24.11+)"
ok "PHP $(php -r 'echo PHP_VERSION;'), Composer, Node $(node -v)"

# CLI and web PHP often have different php.ini files: this checks the CLI one.
# public/.user.ini sets the same limits for PHP-FPM.
upload=$(php -r 'echo ini_get("upload_max_filesize");')
case "$upload" in [0-5]M|[0-9]K|[0-9][0-9]*K|"") warn "upload_max_filesize=$upload in the CLI php.ini; images need 6M (see README)";; esac

# ------------------------------------------------------------------------ .env
ask() { # VAR "question" [default] [flags: secret, optional]
  local var=$1 question=$2 default=${3:-} flags=${4:-} answer=""
  if [ -n "${!var+set}" ]; then export "${var?}"; return; fi # already given (even empty)
  if [ -t 0 ]; then
    if [[ $flags == *secret* ]]; then read -rsp "$question: " answer; echo
    else read -rp "$question${default:+ [$default]}: " answer; fi
  fi
  answer=${answer:-$default}
  [ -n "$answer" ] || [[ $flags == *optional* ]] || fail "$var is required (set it or run in a terminal)"
  printf -v "$var" '%s' "$answer"
  export "${var?}"
}

set_env() { # KEY (value read from the environment variable of the same name)
  KEY=$1 php -r '
    $key = getenv("KEY"); $value = getenv($key);
    $line = $key."=".(preg_match("/^[A-Za-z0-9_.:\/@-]*$/", $value) ? $value : "\"".addcslashes($value, "\"\\\\")."\"");
    $env = file_get_contents(".env");
    $env = preg_match("/^".$key."=.*$/m", $env) ? preg_replace("/^".$key."=.*$/m", addcslashes($line, "\\\\$"), $env) : rtrim($env)."\n".$line."\n";
    file_put_contents(".env", $env);'
}

if [ ! -f .env ]; then
  echo "First deploy: creating .env"
  ask APP_URL "Public URL (https://...)"
  case "$APP_URL" in https://*) ;; *) warn "without https the app can't be installed on phones";; esac
  ask DB_HOST "PostgreSQL host" 127.0.0.1
  ask DB_PORT "PostgreSQL port" 5432
  ask DB_DATABASE "Database name" listmyseries
  ask DB_USERNAME "Database user" listmyseries
  ask DB_PASSWORD "Database password" "" secret
  ask TMDB_API_KEY "TMDB API key (optional: synopses in Portuguese; empty = AniList only)" "" optional
  ask MAIL_HOST "SMTP host (empty = emails only go to the log)" "" optional
  if [ -n "$MAIL_HOST" ]; then
    ask MAIL_PORT "SMTP port" 587
    ask MAIL_USERNAME "SMTP user" "" optional
    ask MAIL_PASSWORD "SMTP password" "" secret,optional
    ask MAIL_FROM_ADDRESS "Sender address" "no-reply@${APP_URL#*://}"
    export MAIL_MAILER=smtp MAIL_SCHEME=null
  else
    warn "no SMTP: new users can't verify their email until you set MAIL_* in .env"
    export MAIL_MAILER=log
  fi

  cp .env.example .env
  chmod 600 .env
  export APP_ENV=production APP_DEBUG=false LOG_LEVEL=warning SESSION_SECURE_COOKIE=true
  case "$APP_URL" in https://*) ;; *) SESSION_SECURE_COOKIE=false;; esac
  for key in APP_ENV APP_DEBUG APP_URL LOG_LEVEL SESSION_SECURE_COOKIE \
             DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD TMDB_API_KEY MAIL_MAILER; do
    set_env "$key"
  done
  if [ "$MAIL_MAILER" = smtp ]; then
    for key in MAIL_SCHEME MAIL_HOST MAIL_PORT MAIL_USERNAME MAIL_PASSWORD MAIL_FROM_ADDRESS; do set_env "$key"; done
  fi
  ok ".env created (mode 600)"
fi

# --------------------------------------------------------------------- deploy
installed=false
[ -f vendor/autoload.php ] && grep -q '^APP_KEY=base64:' .env && installed=true
if $installed; then
  php artisan down --retry=15 || true
  trap 'php artisan up >/dev/null 2>&1 || true' EXIT
fi

composer install --no-dev --optimize-autoloader --no-interaction --no-progress
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force
ok "PHP dependencies"

# Cached config would point the frontend build at stale settings.
php artisan config:clear >/dev/null
npm ci --no-audit --no-fund
npm run build
ok "frontend built"

php artisan migrate --force
[ -L public/storage ] || php artisan storage:link
php artisan optimize
# The worker (docs/deploy/mylistseries-queue.service) exits after its current job; systemd restarts it on the new code.
php artisan queue:restart >/dev/null
ok "database migrated, caches warmed, queue worker restarted"

for dir in storage bootstrap/cache; do
  [ -w "$dir" ] || warn "$dir is not writable by $(id -un); the web server user must be able to write to it"
done

echo "🎉 Deployed. Point the web server at $(pwd)/public (see README)."
