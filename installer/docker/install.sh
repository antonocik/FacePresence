#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PACKAGE_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
COMPOSE_FILE="$PACKAGE_ROOT/installer/docker/docker-compose.yml"
APP_PORT="${APP_PORT:-8080}"

if ! command -v docker >/dev/null 2>&1; then
  echo "✗ Docker belum terpasang." >&2
  echo "  Windows/macOS: pasang Docker Desktop dari https://www.docker.com/products/docker-desktop/" >&2
  echo "  Linux: pasang docker.io / docker-ce dari repository distro Anda." >&2
  exit 1
fi

if docker compose version >/dev/null 2>&1; then
  COMPOSE=(docker compose)
elif command -v docker-compose >/dev/null 2>&1; then
  COMPOSE=(docker-compose)
else
  echo "✗ Docker Compose tidak ditemukan." >&2
  exit 1
fi

cd "$PACKAGE_ROOT"
echo "• Membangun dan menjalankan FacePresence (Docker)..."
APP_PORT="$APP_PORT" "${COMPOSE[@]}" -f "$COMPOSE_FILE" up -d --build

echo "• Menunggu aplikasi siap..."
for _ in $(seq 1 30); do
  if command -v curl >/dev/null 2>&1 && curl -fsS "http://localhost:$APP_PORT/api/health" >/dev/null 2>&1; then
    break
  fi
  sleep 2
done

URL="http://localhost:$APP_PORT"
echo
echo "✓ FacePresence berjalan di $URL"
echo "  Login: admin / admin123"
echo "  Hentikan: APP_PORT=$APP_PORT ${COMPOSE[*]} -f \"$COMPOSE_FILE\" down"
echo "  Hapus database: ${COMPOSE[*]} -f \"$COMPOSE_FILE\" down -v"

if command -v open >/dev/null 2>&1; then
  open "$URL" >/dev/null 2>&1 || true
elif command -v xdg-open >/dev/null 2>&1; then
  xdg-open "$URL" >/dev/null 2>&1 || true
fi
