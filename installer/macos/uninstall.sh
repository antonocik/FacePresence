#!/usr/bin/env bash
set -euo pipefail

INSTALL_DIR="${INSTALL_DIR:-$HOME/Applications/FacePresence}"
LAUNCH_AGENT="$HOME/Library/LaunchAgents/com.facepresence.web.plist"

if [ -f "$LAUNCH_AGENT" ]; then
  launchctl unload "$LAUNCH_AGENT" >/dev/null 2>&1 || true
  rm -f "$LAUNCH_AGENT"
fi

rm -rf "$INSTALL_DIR"
echo "✓ FacePresence dihapus dari $INSTALL_DIR"
echo "  Database MySQL tidak dihapus otomatis."
