#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE_FILE="$ROOT/tests/docker-compose.yml"
export COMPOSE_PROJECT_NAME="${COMPOSE_PROJECT_NAME:-git-alpha-test}"
export WP_PORT="${WP_PORT:-8080}"
export DB_PORT="${DB_PORT:-3307}"

if ! docker info >/dev/null 2>&1; then
  if command -v sg >/dev/null 2>&1; then
    exec sg docker -c "cd $(printf '%q' "$ROOT") && COMPOSE_PROJECT_NAME=$(printf '%q' "$COMPOSE_PROJECT_NAME") WP_PORT=$(printf '%q' "$WP_PORT") DB_PORT=$(printf '%q' "$DB_PORT") bash $(printf '%q' "$0") $(printf '%q ' "$@")"
  fi
  echo "docker is not accessible for this user" >&2
  exit 1
fi

dc() {
  docker compose -f "$COMPOSE_FILE" "$@"
}

wp() {
  dc exec -T wpcli wp --allow-root --path=/var/www/html "$@"
}

if [[ "${1:-}" == "--lint" ]]; then
  out="$(dc exec -T wordpress sh -lc 'cd /var/www/html/wp-content/themes/Git-alpha && find . -name "*.php" -not -path "./tests/*" -print0 | xargs -0 -n1 php -l' 2>&1)" || {
    echo "$out"
    exit 1
  }
  echo "$out"
  if echo "$out" | grep -q 'Parse error'; then
    exit 1
  fi
  exit 0
fi

dc exec -T wordpress sh -lc ': > /var/www/html/wp-content/debug.log'
: > /tmp/wordpress-mail.log

home_code="$(curl -sS -o /tmp/smoke-home.html -w '%{http_code}' "http://127.0.0.1:${WP_PORT}/")"
login_code="$(curl -sS -o /tmp/smoke-login.html -w '%{http_code}' "http://127.0.0.1:${WP_PORT}/wp-login.php")"

[[ "$home_code" == "200" ]] || { echo "home HTTP ${home_code}" >&2; exit 1; }
[[ "$login_code" == "200" ]] || { echo "login HTTP ${login_code}" >&2; exit 1; }
grep -q '<title>' /tmp/smoke-home.html || { echo "home body has no title" >&2; exit 1; }

wp eval 'wp_mail("test@example.com", "Test", "Body");' >/dev/null
grep -q 'test@example.com' /tmp/wordpress-mail.log || { echo "mail capture failed" >&2; exit 1; }

debug="$(dc exec -T wordpress sh -lc 'cat /var/www/html/wp-content/debug.log 2>/dev/null || true')"
fatal="$(printf '%s\n' "$debug" | grep -c 'PHP Fatal error' || true)"
warning="$(printf '%s\n' "$debug" | grep -c 'PHP Warning' || true)"

[[ "$fatal" == "0" ]] || { printf '%s\n' "$debug" >&2; exit 1; }

printf '{"home_http":%s,"login_http":%s,"fatal":%s,"warning":%s}\n' \
  "$home_code" "$login_code" "$fatal" "$warning" > /tmp/wordpress-baseline.json

echo "smoke: ok (warnings=${warning})"
