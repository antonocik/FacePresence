#!/usr/bin/env bash
set -euo pipefail

APP_NAME="FacePresence"
VERSION="1.0.0"
PORT="${PORT:-8000}"
INSTALL_DIR="${INSTALL_DIR:-/opt/facepresence}"
DB_NAME="${DB_NAME:-facepresence_html}"
DB_USER="${DB_USER:-facepresence}"
DB_PASS="${DB_PASS:-facepresence123}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-admin123}"
DB_HOST="${DB_HOST:-localhost}"
DB_PORT="${DB_PORT:-3306}"
ROOT_PASS="${DB_ROOT_PASS:-}"
NO_DEPS=0
NO_SERVICE=0
DRY_RUN=0

usage() {
  cat <<'TXT'
FacePresence — installer Linux

Pemakaian:
  sudo bash installer/linux/install.sh [opsi]

Opsi:
  --port=8000              Port aplikasi (default 8000)
  --dir=/opt/facepresence  Lokasi instalasi
  --db-name=...            Nama database (default facepresence_html)
  --db-user=...            User database (default facepresence)
  --db-pass=...            Password user database
  --root-pass=...          Password root MySQL/MariaDB (kosongkan jika socket auth)
  --admin-user=...         Username admin aplikasi (default admin)
  --admin-pass=...         Password admin aplikasi (default admin123)
  --no-deps                Jangan pasang paket sistem
  --no-service             Jangan buat/start systemd service
  --dry-run                Tampilkan langkah tanpa mengubah sistem
  -h, --help               Bantuan
TXT
}

for arg in "$@"; do
  case "$arg" in
    --port=*) PORT="${arg#*=}" ;;
    --dir=*) INSTALL_DIR="${arg#*=}" ;;
    --db-name=*) DB_NAME="${arg#*=}" ;;
    --db-user=*) DB_USER="${arg#*=}" ;;
    --db-pass=*) DB_PASS="${arg#*=}" ;;
    --root-pass=*) ROOT_PASS="${arg#*=}" ;;
    --admin-user=*) ADMIN_USER="${arg#*=}" ;;
    --admin-pass=*) ADMIN_PASS="${arg#*=}" ;;
    --no-deps) NO_DEPS=1 ;;
    --no-service) NO_SERVICE=1 ;;
    --dry-run) DRY_RUN=1 ;;
    -h|--help) usage; exit 0 ;;
    *) echo "Opsi tidak dikenal: $arg" >&2; usage; exit 2 ;;
  esac
done

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PACKAGE_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
SOURCE_DIR="$PACKAGE_ROOT/html"

if [ ! -f "$SOURCE_DIR/index.html" ]; then
  echo "✗ Sumber aplikasi tidak ditemukan di $SOURCE_DIR" >&2
  exit 1
fi

if [ "$(id -u)" -eq 0 ]; then
  SUDO=()
else
  if ! command -v sudo >/dev/null 2>&1; then
    echo "✗ Jalankan sebagai root atau pasang sudo." >&2
    exit 1
  fi
  SUDO=(sudo)
fi

run_root() {
  if [ "$DRY_RUN" -eq 1 ]; then
    printf '+ '; printf '%q ' "${SUDO[@]}" "$@"; echo
  else
    "${SUDO[@]}" "$@"
  fi
}

install_dependencies() {
  if [ "$NO_DEPS" -eq 1 ]; then
    echo "• Melewati pemasangan dependensi (--no-deps)."
    return
  fi

  if command -v apt-get >/dev/null 2>&1; then
    echo "• Memasang PHP CLI, ekstensi MySQL, dan MariaDB (apt)..."
    run_root apt-get update -qq
    run_root env DEBIAN_FRONTEND=noninteractive apt-get install -y php-cli php-mysql mariadb-server
  elif command -v dnf >/dev/null 2>&1; then
    echo "• Memasang dependensi (dnf)..."
    run_root dnf install -y php-cli php-mysqlnd mariadb-server
  elif command -v yum >/dev/null 2>&1; then
    echo "• Memasang dependensi (yum)..."
    run_root yum install -y php-cli php-mysqlnd mariadb-server
  elif command -v pacman >/dev/null 2>&1; then
    echo "• Memasang dependensi (pacman)..."
    run_root pacman -Sy --needed --noconfirm php php-mariadb mariadb
  elif command -v zypper >/dev/null 2>&1; then
    echo "• Memasang dependensi (zypper)..."
    run_root zypper --non-interactive install php8 php8-mysql mariadb
  else
    echo "⚠ Package manager tidak dikenali. Pasang manual: PHP >= 8.1 + pdo_mysql + MariaDB/MySQL." >&2
  fi
}

ensure_database() {
  echo "• Menyalakan MariaDB/MySQL..."
  if command -v systemctl >/dev/null 2>&1; then
    run_root systemctl enable --now mariadb >/dev/null 2>&1 || \
      run_root systemctl enable --now mysql >/dev/null 2>&1 || true
  elif command -v service >/dev/null 2>&1; then
    run_root service mariadb start >/dev/null 2>&1 || run_root service mysql start >/dev/null 2>&1 || true
  fi

  if [ "$DRY_RUN" -eq 1 ]; then
    echo "+ tunggu database di $DB_HOST:$DB_PORT"
    return
  fi

  local php_bin
  php_bin="$(command -v php || true)"
  if [ -z "$php_bin" ]; then
    echo "✗ PHP tidak ditemukan setelah pemasangan dependensi." >&2
    exit 1
  fi

  for _ in $(seq 1 30); do
    if "${SUDO[@]}" env DB_HOST="$DB_HOST" DB_PORT="$DB_PORT" DB_ROOT_PASS="$ROOT_PASS" "$php_bin" -r '
      try {
        new PDO("mysql:host=" . getenv("DB_HOST") . ";port=" . getenv("DB_PORT"), "root", getenv("DB_ROOT_PASS") ?: null);
        exit(0);
      } catch (Throwable $e) { exit(1); }
    ' 2>/dev/null; then
      return
    fi
    sleep 2
  done

  echo "✗ Database belum siap. Pastikan MariaDB/MySQL berjalan di $DB_HOST:$DB_PORT." >&2
  echo "  Jika root memakai password, jalankan ulang dengan --root-pass=PASSWORD." >&2
  exit 1
}

copy_application() {
  echo "• Menyalin aplikasi ke $INSTALL_DIR..."
  run_root install -d -m 0755 "$INSTALL_DIR"
  if [ "$DRY_RUN" -eq 1 ]; then
    echo "+ cp -a $SOURCE_DIR/. $INSTALL_DIR/"
  else
    "${SUDO[@]}" cp -a "$SOURCE_DIR/." "$INSTALL_DIR/"
    "${SUDO[@]}" chmod -R a+rX "$INSTALL_DIR"
  fi
}

setup_database() {
  echo "• Membuat database, tabel, dan akun admin..."
  local args=(
    "bin/setup.php"
    "--host=$DB_HOST"
    "--port=$DB_PORT"
    "--db=$DB_NAME"
    "--app-user=$DB_USER"
    "--app-pass=$DB_PASS"
    "--admin-user=$ADMIN_USER"
    "--admin-pass=$ADMIN_PASS"
  )
  if [ -n "$ROOT_PASS" ]; then
    args+=("--root-pass=$ROOT_PASS")
  fi
  if [ "$DRY_RUN" -eq 1 ]; then
    printf '+ cd %q && php ' "$INSTALL_DIR"; printf '%q ' "${args[@]}"; echo
  else
    (cd "$INSTALL_DIR" && "${SUDO[@]}" php "${args[@]}")
  fi
}

detect_web_user() {
  local candidate
  for candidate in www-data apache http nobody; do
    if id -u "$candidate" >/dev/null 2>&1; then
      echo "$candidate"
      return
    fi
  done
  echo "nobody"
}

start_service() {
  if [ "$NO_SERVICE" -eq 1 ]; then
    echo "• Service dilewati (--no-service)."
    return
  fi

  local php_bin web_user
  php_bin="$(command -v php || echo /usr/bin/php)"
  web_user="$(detect_web_user)"

  if command -v systemctl >/dev/null 2>&1; then
    echo "• Membuat systemd service FacePresence..."
    local unit_file
    unit_file="$(mktemp)"
    cat > "$unit_file" <<UNIT
[Unit]
Description=FacePresence — Face Attendance
After=network.target mariadb.service mysql.service

[Service]
Type=simple
User=$web_user
WorkingDirectory=$INSTALL_DIR
ExecStart=$php_bin -d session.save_path=$INSTALL_DIR/var/sessions -S 127.0.0.1:$PORT -t $INSTALL_DIR $INSTALL_DIR/router.php
Restart=on-failure
RestartSec=3
NoNewPrivileges=true

[Install]
WantedBy=multi-user.target
UNIT
    run_root install -d -m 0775 -o "$web_user" -g "$web_user" "$INSTALL_DIR/var/sessions"
    run_root install -m 0644 "$unit_file" /etc/systemd/system/facepresence.service
    rm -f "$unit_file"
    run_root systemctl daemon-reload
    run_root systemctl enable --now facepresence.service
    echo "✓ Service aktif: systemctl status facepresence"
    return
  fi

  echo "• systemd tidak tersedia; menjalankan server di background..."
  if [ "$DRY_RUN" -eq 1 ]; then
    echo "+ cd $INSTALL_DIR && nohup $php_bin -S 127.0.0.1:$PORT -t $INSTALL_DIR $INSTALL_DIR/router.php &"
    return
  fi
  mkdir -p "$INSTALL_DIR/var/sessions"
  (cd "$INSTALL_DIR" && nohup "$php_bin" -d "session.save_path=$INSTALL_DIR/var/sessions" \
    -S "127.0.0.1:$PORT" -t "$INSTALL_DIR" "$INSTALL_DIR/router.php" \
    > "$INSTALL_DIR/var/server.log" 2>&1 & echo $! > "$INSTALL_DIR/var/server.pid")
  echo "✓ Server berjalan dengan PID $(cat "$INSTALL_DIR/var/server.pid")"
}

echo "FacePresence $VERSION — installer Linux"
echo "Install dir : $INSTALL_DIR"
echo "URL         : http://localhost:$PORT"
echo "Database    : $DB_NAME @ $DB_HOST:$DB_PORT"
echo

install_dependencies
ensure_database
copy_application
setup_database
start_service

echo
echo "✓ Instalasi selesai."
echo "  Buka   : http://localhost:$PORT"
echo "  Login  : $ADMIN_USER / $ADMIN_PASS"
echo "  Ubah password default melalui menu Pengaturan."
if [ "$NO_SERVICE" -eq 1 ]; then
  echo "  Jalankan manual: cd $INSTALL_DIR && php -S 0.0.0.0:$PORT -t . router.php"
fi
