#!/bin/sh
# Only the API, an empty database and Redis. No bot checkout or Telegram credentials.
set -eu
cd "$(dirname "$0")/.."
name="monitorapitest$(openssl rand -hex 6)"
tmpdir=$(mktemp -d)
sh scripts/init.sh "$tmpdir/check.env"
unset APP_KEY DB_PASSWORD JWT_SECRET BOT_API_KEY REDIS_PASSWORD
export API_PORT=0
export MONITOR_ADMIN_PASSWORD="$(openssl rand -hex 20)"
compose_test() {
  docker compose --env-file "$tmpdir/check.env" -p "$name" -f compose.yaml -f compose.test.yaml "$@"
}
cleanup() {
  compose_test down -v --remove-orphans
  rm -f "$tmpdir/check.env"
  rmdir "$tmpdir"
}
trap cleanup EXIT
compose_test up -d --build --wait backend
compose_test exec -T backend php tests/run.php
compose_test exec -T -e MONITOR_ADMIN_PASSWORD backend php artisan monitor:admin root@example.org
compose_test exec -T -e MONITOR_ADMIN_PASSWORD backend php tests/http.php
