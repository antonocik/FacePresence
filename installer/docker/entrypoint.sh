#!/bin/sh
set -eu

: "${DB_HOST:=db}"
: "${DB_PORT:=3306}"
: "${DB_NAME:=facepresence_html}"
: "${DB_USER:=facepresence}"
: "${DB_PASS:=facepresence123}"
: "${DB_ROOT_PASSWORD:=facepresence_root}"
: "${ADMIN_USER:=admin}"
: "${ADMIN_PASS:=admin123}"

echo "Menunggu database ${DB_HOST}:${DB_PORT}..."
ready=0
for _ in $(seq 1 60); do
  if DB_HOST="$DB_HOST" DB_PORT="$DB_PORT" DB_ROOT_PASSWORD="$DB_ROOT_PASSWORD" php -r '
    try {
      new PDO("mysql:host=" . getenv("DB_HOST") . ";port=" . getenv("DB_PORT"), "root", getenv("DB_ROOT_PASSWORD"));
      exit(0);
    } catch (Throwable $e) { exit(1); }
  ' 2>/dev/null; then
    ready=1
    break
  fi
  sleep 2
done

if [ "$ready" -eq 0 ]; then
  echo "Database belum siap; container tetap dijalankan agar bisa dicek." >&2
else
  php /var/www/html/bin/setup.php \
    --host="$DB_HOST" \
    --port="$DB_PORT" \
    --root-user=root \
    --root-pass="$DB_ROOT_PASSWORD" \
    --db="$DB_NAME" \
    --app-user="$DB_USER" \
    --app-pass="$DB_PASS" \
    --admin-user="$ADMIN_USER" \
    --admin-pass="$ADMIN_PASS" || true
fi

exec "$@"
