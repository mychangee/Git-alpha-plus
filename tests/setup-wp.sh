#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE_FILE="$ROOT/tests/docker-compose.yml"
export COMPOSE_PROJECT_NAME="${COMPOSE_PROJECT_NAME:-git-alpha-test}"
export WP_PORT="${WP_PORT:-8080}"
export DB_PORT="${DB_PORT:-3307}"

if ! docker info >/dev/null 2>&1; then
  if command -v sg >/dev/null 2>&1; then
    exec sg docker -c "cd $(printf '%q' "$ROOT") && COMPOSE_PROJECT_NAME=$(printf '%q' "$COMPOSE_PROJECT_NAME") WP_PORT=$(printf '%q' "$WP_PORT") DB_PORT=$(printf '%q' "$DB_PORT") bash $(printf '%q' "$0")"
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

mkdir -p /tmp/opencode/wp-mail
touch /tmp/opencode/wp-mail/wordpress-mail.log
chmod 777 /tmp/opencode/wp-mail 2>/dev/null || true
chmod 666 /tmp/opencode/wp-mail/wordpress-mail.log 2>/dev/null || true
ln -sfn /tmp/opencode/wp-mail/wordpress-mail.log /tmp/wordpress-mail.log

dc up -d

for _ in $(seq 1 60); do
  if dc exec -T mysql mysqladmin ping -h 127.0.0.1 -uwordpress -pwordpress --silent >/dev/null 2>&1; then
    break
  fi
  sleep 2
done

for _ in $(seq 1 90); do
  if dc exec -T wpcli test -f /var/www/html/wp-includes/version.php >/dev/null 2>&1; then
    break
  fi
  sleep 2
done

if ! dc exec -T wpcli test -f /var/www/html/wp-config.php >/dev/null 2>&1; then
  wp config create \
    --dbname=wordpress \
    --dbuser=wordpress \
    --dbpass=wordpress \
    --dbhost=mysql:3306 \
    --force
fi

wp config set WP_DEBUG true --raw >/dev/null
wp config set WP_DEBUG_LOG /var/www/html/wp-content/debug.log >/dev/null
wp config set WP_DEBUG_DISPLAY false --raw >/dev/null
wp config set DISABLE_WP_CRON true --raw >/dev/null

for _ in $(seq 1 60); do
  if curl -sS -o /dev/null "http://127.0.0.1:${WP_PORT}/wp-login.php" >/dev/null 2>&1; then
    break
  fi
  sleep 2
done

if ! wp core is-installed >/dev/null 2>&1; then
  wp core install \
    --url="http://localhost:${WP_PORT}" \
    --title="Git-alpha Test" \
    --admin_user=admin \
    --admin_password=adminpass \
    --admin_email=admin@example.com \
    --skip-email
fi

wp theme activate Git-alpha >/dev/null
wp rewrite structure '/%postname%/' --hard >/dev/null 2>&1 || true
wp eval-file /var/www/html/wp-content/themes/Git-alpha/tests/seed.php >/dev/null
if dc exec -T wpcli test -f /var/www/html/wp-content/themes/Git-alpha/tests/seed-payments.php >/dev/null 2>&1; then
  wp eval-file /var/www/html/wp-content/themes/Git-alpha/tests/seed-payments.php >/dev/null
fi
if dc exec -T wpcli test -f /var/www/html/wp-content/themes/Git-alpha/tests/seed-weauth.php >/dev/null 2>&1; then
  wp eval-file /var/www/html/wp-content/themes/Git-alpha/tests/seed-weauth.php >/dev/null
fi
if dc exec -T wpcli test -f /var/www/html/wp-content/themes/Git-alpha/tests/seed-hardening.php >/dev/null 2>&1; then
  wp eval-file /var/www/html/wp-content/themes/Git-alpha/tests/seed-hardening.php >/dev/null
fi
if dc exec -T wpcli test -f /var/www/html/wp-content/themes/Git-alpha/tests/seed-performance.php >/dev/null 2>&1; then
  wp eval-file /var/www/html/wp-content/themes/Git-alpha/tests/seed-performance.php >/dev/null
fi

printf 'smoke: ready\n' > /tmp/wordpress-setup.log
echo "setup: ready on http://localhost:${WP_PORT}"
