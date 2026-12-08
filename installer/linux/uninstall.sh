#!/usr/bin/env bash
set -euo pipefail

INSTALL_DIR="${INSTALL_DIR:-/opt/facepresence}"

if [ "$(id -u)" -eq 0 ]; then SUDO=(); else SUDO=(sudo); fi

echo "Menghapus FacePresence dari $INSTALL_DIR..."
if command -v systemctl >/dev/null 2>&1; then
  "${SUDO[@]}" systemctl disable --now facepresence.service >/dev/null 2>&1 || true
  "${SUDO[@]}" rm -f /etc/systemd/system/facepresence.service
  "${SUDO[@]}" systemctl daemon-reload >/dev/null 2>&1 || true
fi
if [ -f "$INSTALL_DIR/var/server.pid" ]; then
  "${SUDO[@]}" kill "$(cat "$INSTALL_DIR/var/server.pid")" >/dev/null 2>&1 || true
fi
"${SUDO[@]}" rm -rf "$INSTALL_DIR"

echo "✓ Aplikasi dihapus. Database MySQL tidak dihapus otomatis."
echo "  Untuk menghapus database:"
echo "  sudo mysql -e \"DROP DATABASE IF EXISTS facepresence_html; DROP USER IF EXISTS 'facepresence'@'localhost';\""
