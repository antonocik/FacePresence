#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"

PORT="${PORT:-8000}"
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"

echo "FacePresence (PHP) berjalan di http://localhost:${PORT}"
exec php -S "0.0.0.0:${PORT}" -t public public/router.php
