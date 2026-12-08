#!/usr/bin/env bash
set -euo pipefail

VERSION="1.0.0"
PORT="${PORT:-8000}"
INSTALL_DIR="${INSTALL_DIR:-$HOME/Applications/FacePresence}"
DB_NAME="${DB_NAME:-facepresence_html}"
DB_USER="${DB_USER:-facepresence}"
DB_PASS="${DB_PASS:-facepresence123}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-admin123}"
NO_DEPS=0
NO_SERVICE=0
DRY_RUN=0

usage() {
  cat <<'TXT'
FacePresence — installer macOS

Pemakaian:
  bash installer/macos/install.sh [opsi]

Opsi:
  --port=8000                    Port aplikasi
  --dir="$HOME/Applications/FacePresence"
  --db-name=...                  Nama database
  --db-user=...                  User database
  --db-pass=...                  Password database
  --admin-user=...               Username admin
  --admin-pass=...               Password admin
  --no-deps                      Jangan pasang PHP/MariaDB via Homebrew
  --no-service                   Jangan buat LaunchAgent
  --dry-run                      Tampilkan langkah saja
  -h, --help                     Bantuan
TXT
}

for arg in "$@"; do
  case "$arg" in
    --port=*) PORT="${arg#*=}" ;;
    --dir=*) INSTALL_DIR="${arg#*=}" ;;
    --db-name=*) DB_NAME="${arg#*=}" ;;
    --db-user=*) DB_USER="${arg#*=}" ;;
    --db-pass=*) DB_PASS="${arg#*=}" ;;
    --admin-user=*) ADMIN_USER="${arg#*=}" ;;
    --admin-pass=*) ADMIN_PASS="${arg#*=}" ;;
    --no-deps) NO_DEPS=1 ;;
    --no-service) NO_SERVICE=1 ;;
    --dry-run) DRY_RUN=1 ;;
    -h|--help) usage; exit 0 ;;
    *) echo "Opsi tidak dikenal: $arg" >&2; usage; exit 2 ;;
  esac
done

if [ "$(uname -s)" != "Darwin" ]; then
  echo "✗ Installer ini khusus macOS. Untuk Linux gunakan installer/linux/install.sh." >&2
  exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PACKAGE_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
SOURCE_DIR="$PACKAGE_ROOT/html"

if [ ! -f "$SOURCE_DIR/index.html" ]; then
  echo "✗ Sumber aplikasi tidak ditemukan di $SOURCE_DIR" >&2
  exit 1
fi

if ! command -v brew >/dev/null 2>&1; then
  echo "✗ Homebrew belum terpasang." >&2
  echo "  Pasang Homebrew dari https://brew.sh lalu jalankan installer ini lagi." >&2
  echo "  (Installer tidak menjalankan script curl | bash secara otomatis.)" >&2
  exit 1
fi

if [ "$NO_DEPS" -eq 0 ]; then
  echo "• Memasang PHP dan MariaDB via Homebrew..."
  if [ "$DRY_RUN" -eq 1 ]; then
    echo "+ brew install php mariadb"
  else
    brew list php >/dev/null 2>&1 || brew install php
    brew list mariadb >/dev/null 2>&1 || brew install mariadb
  fi
fi

BREW_PREFIX="$(brew --prefix)"
PHP_BIN="$BREW_PREFIX/bin/php"
MYSQL_BIN="$BREW_PREFIX/bin/mysql"
MYSQLADMIN_BIN="$BREW_PREFIX/bin/mysqladmin"
if [ ! -x "$PHP_BIN" ]; then
  PHP_BIN="$(command -v php || true)"
fi
if [ -z "$PHP_BIN" ] || [ ! -x "$PHP_BIN" ]; then
  echo "✗ PHP tidak ditemukan setelah instalasi." >&2
  exit 1
fi

echo "• Menyalakan MariaDB..."
if [ "$DRY_RUN" -eq 1 ]; then
  echo "+ brew services start mariadb"
else
  brew services start mariadb >/dev/null 2>&1 || true
fi

if [ "$DRY_RUN" -eq 0 ]; then
  for _ in $(seq 1 30); do
    if "$MYSQLADMIN_BIN" ping --silent >/dev/null 2>&1 || "$MYSQL_BIN" -uroot -e 'SELECT 1' >/dev/null 2>&1; then
      break
    fi
    sleep 2
  done
fi

echo "• Menyalin aplikasi ke $INSTALL_DIR..."
if [ "$DRY_RUN" -eq 1 ]; then
  echo "+ mkdir -p $INSTALL_DIR && cp -a $SOURCE_DIR/. $INSTALL_DIR/"
else
  mkdir -p "$INSTALL_DIR"
  cp -a "$SOURCE_DIR/." "$INSTALL_DIR/"
  chmod -R a+rX "$INSTALL_DIR"
fi

echo "• Membuat database dan akun admin..."
if [ "$DRY_RUN" -eq 1 ]; then
  echo "+ cd $INSTALL_DIR && $PHP_BIN bin/setup.php --host=localhost --db=$DB_NAME --app-user=$DB_USER --app-pass=... --admin-user=$ADMIN_USER --admin-pass=..."
else
  (cd "$INSTALL_DIR" && "$PHP_BIN" bin/setup.php \
    --host=localhost \
    --db="$DB_NAME" \
    --app-user="$DB_USER" \
    --app-pass="$DB_PASS" \
    --admin-user="$ADMIN_USER" \
    --admin-pass="$ADMIN_PASS")
fi

LAUNCH_AGENT="$HOME/Library/LaunchAgents/com.facepresence.web.plist"
if [ "$NO_SERVICE" -eq 0 ]; then
  echo "• Membuat LaunchAgent FacePresence..."
  if [ "$DRY_RUN" -eq 1 ]; then
    echo "+ tulis $LAUNCH_AGENT"
  else
    mkdir -p "$HOME/Library/LaunchAgents" "$INSTALL_DIR/var/log" "$INSTALL_DIR/var/sessions"
    cat > "$LAUNCH_AGENT" <<PLIST
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
  <key>Label</key><string>com.facepresence.web</string>
  <key>ProgramArguments</key>
  <array>
    <string>$PHP_BIN</string>
    <string>-d</string><string>session.save_path=$INSTALL_DIR/var/sessions</string>
    <string>-S</string><string>127.0.0.1:$PORT</string>
    <string>-t</string><string>$INSTALL_DIR</string>
    <string>$INSTALL_DIR/router.php</string>
  </array>
  <key>WorkingDirectory</key><string>$INSTALL_DIR</string>
  <key>RunAtLoad</key><true/>
  <key>KeepAlive</key><true/>
  <key>StandardOutPath</key><string>$INSTALL_DIR/var/log/facepresence.log</string>
  <key>StandardErrorPath</key><string>$INSTALL_DIR/var/log/facepresence.err.log</string>
</dict>
</plist>
PLIST
    launchctl unload "$LAUNCH_AGENT" >/dev/null 2>&1 || true
    launchctl load -w "$LAUNCH_AGENT"
  fi
fi

cat > "$INSTALL_DIR/Start FacePresence.command" <<CMD
#!/bin/bash
open "http://localhost:$PORT"
CMD
chmod 0755 "$INSTALL_DIR/Start FacePresence.command" 2>/dev/null || true

if [ "$DRY_RUN" -eq 0 ] && command -v open >/dev/null 2>&1; then
  open "http://localhost:$PORT" >/dev/null 2>&1 || true
fi

echo
echo "✓ Instalasi selesai."
echo "  Buka   : http://localhost:$PORT"
echo "  Login  : $ADMIN_USER / $ADMIN_PASS"
echo "  Folder : $INSTALL_DIR"
echo "  Ubah password default melalui menu Pengaturan."
