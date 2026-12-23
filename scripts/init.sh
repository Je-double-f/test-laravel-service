#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
target=${1:-.env}
command -v openssl >/dev/null || { echo 'OpenSSL is required.' >&2; exit 1; }
[ ! -e "$target" ] || { echo "Existing $target kept." >&2; exit 0; }
umask 077
set -C
{
  echo 'API_PORT=8080'
  printf 'APP_KEY=base64:%s\n' "$(openssl rand -base64 32)"
  for key in JWT_SECRET BOT_API_KEY DB_PASSWORD REDIS_PASSWORD; do
    printf '%s=%s\n' "$key" "$(openssl rand -hex 40)"
  done
} > "$target"
echo "Created $target."
