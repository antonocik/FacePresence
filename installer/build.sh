#!/usr/bin/env bash
set -euo pipefail

VERSION="1.0.0"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="$ROOT/html/downloads"
WORK="$ROOT/installer/build/work"
TARGET="$WORK/FacePresence"

rm -rf "$WORK"
mkdir -p "$WORK" "$DIST"

normalize_tree() {
  local target="$1"
  find "$target" -type d -exec chmod g-s {} + 2>/dev/null || true
  find "$target" -type d -exec chmod 0755 {} + 2>/dev/null || true
  find "$target" -type f -exec chmod 0644 {} + 2>/dev/null || true
  find "$target" -type f \( -name '*.sh' -o -name '*.command' -o -name '*.bat' -o -name '*.ps1' \) -exec chmod 0755 {} + 2>/dev/null || true
}

copy_app() {
  local destination="$1"
  mkdir -p "$destination/installer"
  cp -a "$ROOT/html" "$destination/html"
  rsync -a --exclude build "$ROOT/installer/" "$destination/installer/"
  cp "$ROOT/README.md" "$destination/README.md"
  cp "$ROOT/AGENTS.md" "$destination/AGENTS.md" 2>/dev/null || true
  rm -f "$destination/html/.env"
  rm -rf "$destination/html/data" "$destination/html/__pycache__"
  find "$destination/html/downloads" -maxdepth 1 -type f \
    \( -name 'FacePresence-*' -o -name 'facepresence_*.deb' -o -name 'SHA256SUMS.txt' \) -delete 2>/dev/null || true
  rm -rf "$destination/html/downloads/installers"
}

echo "== Menyiapkan source =="
copy_app "$TARGET"
normalize_tree "$TARGET"

# Perbarui paket source HTML agar memuat .htaccess terbaru.
SRC="$WORK/source/facepresence-html"
mkdir -p "$WORK/source"
cp -a "$ROOT/html" "$SRC"
rm -f "$SRC/.env"
rm -rf "$SRC/downloads" "$SRC/data" "$SRC/__pycache__"
normalize_tree "$SRC"
(cd "$WORK/source" && rm -f "$DIST/facepresence-html.zip" && zip -qr "$DIST/facepresence-html.zip" facepresence-html)

# Paket semua source harus memuat HTML + dokumentasi terbaru.
ALLSRC="$WORK/source-all/facepresence"
mkdir -p "$ALLSRC"
rsync -a \
  --exclude '.git' --exclude '__pycache__' --exclude '.venv' \
  --exclude 'data' --exclude '.env' --exclude 'downloads' --exclude 'storage/*' \
  "$ROOT/app" "$ROOT/html" "$ROOT/php" "$ROOT/tests" "$ALLSRC/"
normalize_tree "$ALLSRC"
(cd "$WORK/source-all" && rm -f "$DIST/facepresence-all.zip" && zip -qr "$DIST/facepresence-all.zip" facepresence)

echo "== Linux tar.gz =="
tar -czf "$DIST/FacePresence-Linux-Installer.tar.gz" -C "$WORK" FacePresence

echo "== macOS zip =="
MAC="$WORK/FacePresence-macOS"
cp -a "$TARGET" "$MAC"
cp "$ROOT/installer/macos/Install FacePresence.command" "$MAC/Install FacePresence.command"
chmod 0755 "$MAC/Install FacePresence.command" "$MAC/installer/macos/install.sh"
(cd "$WORK" && rm -f "$DIST/FacePresence-macOS-Installer.zip" && zip -qry "$DIST/FacePresence-macOS-Installer.zip" FacePresence-macOS)

echo "== Windows portable zip =="
WIN="$WORK/FacePresence-Windows"
cp -a "$TARGET" "$WIN"
cat > "$WIN/Install FacePresence.bat" <<'BAT'
@echo off
call "%~dp0installer\windows\install.bat" %*
BAT
(cd "$WORK" && rm -f "$DIST/FacePresence-Windows-Portable.zip" && zip -qry "$DIST/FacePresence-Windows-Portable.zip" FacePresence-Windows)

echo "== Docker zip =="
DOCKER="$WORK/FacePresence-Docker"
cp -a "$TARGET" "$DOCKER"
cp "$ROOT/installer/docker/Install FacePresence.bat" "$DOCKER/Install FacePresence.bat"
cp "$ROOT/installer/docker/Install FacePresence.sh" "$DOCKER/Install FacePresence.sh"
chmod 0755 "$DOCKER/Install FacePresence.sh" "$DOCKER/installer/docker/install.sh"
(cd "$WORK" && rm -f "$DIST/FacePresence-Docker-Installer.zip" && zip -qry "$DIST/FacePresence-Docker-Installer.zip" FacePresence-Docker)

echo "== Debian package =="
DEB="$WORK/deb/facepresence_${VERSION}_all"
mkdir -p "$DEB/DEBIAN" "$DEB/opt/facepresence" "$DEB/lib/systemd/system"
cp -a "$TARGET/html/." "$DEB/opt/facepresence/"
cp "$ROOT/installer/linux/facepresence.service" "$DEB/lib/systemd/system/facepresence.service"
chmod 0644 "$DEB/lib/systemd/system/facepresence.service"
cp "$ROOT/installer/linux/deb-postinst" "$DEB/DEBIAN/postinst"
cp "$ROOT/installer/linux/deb-prerm" "$DEB/DEBIAN/prerm"
chmod g-s "$DEB" "$DEB/DEBIAN"
chmod 0755 "$DEB/DEBIAN" "$DEB/DEBIAN/postinst" "$DEB/DEBIAN/prerm"
cat > "$DEB/DEBIAN/control" <<CONTROL
Package: facepresence
Version: $VERSION
Section: web
Priority: optional
Architecture: all
Depends: php-cli, php-mysql, mariadb-server | mysql-server
Maintainer: FacePresence <admin@localhost>
Description: FacePresence - absensi karyawan dengan pengenalan wajah
 Aplikasi absensi berbasis web dengan face recognition (face-api.js),
 PHP, dan MySQL/MariaDB.
CONTROL
rm -f "$DIST/facepresence_${VERSION}_all.deb"
dpkg-deb --build --root-owner-group "$DEB" "$DIST/facepresence_${VERSION}_all.deb" >/dev/null

echo "== Windows EXE (NSIS) =="
if command -v makensis >/dev/null 2>&1; then
  makensis -V2 -DSOURCE_DIR="$TARGET" -DOUTPUT_FILE="$DIST/FacePresence-Setup-Windows.exe" "$ROOT/installer/windows/facepresence.nsi"
else
  echo "⚠ makensis tidak tersedia; file .exe dilewati."
fi

echo "== Paket semua installer =="
ALL="$WORK/all/FacePresence-Installer-All"
mkdir -p "$ALL"
for artifact in \
  "FacePresence-Setup-Windows.exe" \
  "FacePresence-Windows-Portable.zip" \
  "FacePresence-macOS-Installer.zip" \
  "facepresence_${VERSION}_all.deb" \
  "FacePresence-Linux-Installer.tar.gz" \
  "FacePresence-Docker-Installer.zip"; do
  if [ -f "$DIST/$artifact" ]; then cp "$DIST/$artifact" "$ALL/"; fi
done
cp "$ROOT/installer/README.md" "$ALL/README-INSTALLER.md"
(cd "$WORK/all" && rm -f "$DIST/FacePresence-Installer-All.zip" && zip -qry "$DIST/FacePresence-Installer-All.zip" FacePresence-Installer-All)

echo "== Paket lengkap (installer + source) =="
COMPLETE="$WORK/complete/FacePresence-Complete"
mkdir -p "$COMPLETE/installers" "$COMPLETE/source"
for artifact in \
  "FacePresence-Setup-Windows.exe" \
  "FacePresence-Windows-Portable.zip" \
  "FacePresence-macOS-Installer.zip" \
  "facepresence_${VERSION}_all.deb" \
  "FacePresence-Linux-Installer.tar.gz" \
  "FacePresence-Docker-Installer.zip"; do
  if [ -f "$DIST/$artifact" ]; then cp "$DIST/$artifact" "$COMPLETE/installers/"; fi
done
for artifact in \
  "facepresence-all.zip" \
  "facepresence-html.zip" \
  "facepresence-php.zip" \
  "facepresence-python.zip"; do
  if [ -f "$DIST/$artifact" ]; then cp "$DIST/$artifact" "$COMPLETE/source/"; fi
done
cp "$ROOT/installer/README.md" "$COMPLETE/installers/README-INSTALLER.md"
cp "$ROOT/README.md" "$COMPLETE/README.md"
cat > "$COMPLETE/README-UNDUHAN.md" <<'TXT'
# FacePresence — Unduhan Lengkap

Arsip ini berisi semua installer dan semua paket source FacePresence.

## Isi

- `installers/` — Windows EXE, Windows portable, macOS, Debian, Linux tar.gz, Docker.
- `source/` — source lengkap, HTML + MySQL, PHP + MySQL, Python legacy.
- `installers/README-INSTALLER.md` — panduan pemasangan per sistem operasi.

## Login default

- Username: `admin`
- Password: `admin123`

Ganti password default sebelum dipakai produksi.

## Catatan

- Tidak ada file `.env`, database, foto absensi, atau data pribadi di arsip ini.
- Beberapa installer membutuhkan koneksi internet untuk memasang dependensi
  (PHP, MariaDB, atau image Docker).
TXT
(cd "$COMPLETE" && sha256sum installers/* source/* README.md README-UNDUHAN.md > SHA256SUMS.txt)
(cd "$WORK/complete" && rm -f "$DIST/FacePresence-Complete-All.zip" && zip -qry "$DIST/FacePresence-Complete-All.zip" FacePresence-Complete)

echo "== SHA256 =="
(cd "$DIST" && sha256sum FacePresence-Setup-Windows.exe FacePresence-Windows-Portable.zip FacePresence-macOS-Installer.zip facepresence_${VERSION}_all.deb FacePresence-Linux-Installer.tar.gz FacePresence-Docker-Installer.zip FacePresence-Installer-All.zip FacePresence-Complete-All.zip 2>/dev/null > SHA256SUMS.txt || true)

echo
echo "✓ Artefak installer:"
ls -lh "$DIST"/FacePresence-* "$DIST"/facepresence_*.deb "$DIST"/SHA256SUMS.txt 2>/dev/null || true
