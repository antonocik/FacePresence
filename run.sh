#!/usr/bin/env bash
# Menjalankan FacePresence dengan uvicorn.
set -euo pipefail

HOST="${HOST:-0.0.0.0}"
PORT="${PORT:-8000}"

exec python3 -m uvicorn app.main:app --host "$HOST" --port "$PORT" --proxy-headers
