# FacePresence — Installer

Paket installer untuk aplikasi **FacePresence** (HTML + PHP + MySQL).

## Pilihan installer

| OS | File | Metode |
|---|---|---|
| Windows | `FacePresence-Setup-Windows.exe` | Installer NSIS, lalu setup PHP/MySQL |
| Windows | `FacePresence-Windows-Portable.zip` | Jalankan `installer/windows/install.bat` |
| macOS | `FacePresence-macOS-Installer.zip` | Buka `Install FacePresence.command` |
| Linux | `facepresence_1.0.0_all.deb` | `sudo apt install ./facepresence_1.0.0_all.deb` |
| Linux | `FacePresence-Linux-Installer.tar.gz` | `sudo bash installer/linux/install.sh` |
| Semua OS | `FacePresence-Docker-Installer.zip` | Docker Compose (paling konsisten) |
| Semua OS | `FacePresence-Complete-All.zip` | Semua installer + semua source dalam satu ZIP |

## Windows

1. Jalankan `FacePresence-Setup-Windows.exe`.
2. Setelah file terpasang, installer menawarkan menjalankan setup.
3. Setup membutuhkan **PHP 8.1+** dan **MySQL/MariaDB**.
   - Jika `winget` tersedia, installer mencoba memasang PHP dan MariaDB otomatis.
   - Jika memakai XAMPP/Laragon, pastikan `php.exe` terdeteksi dan MySQL sudah
     dinyalakan dari panel XAMPP/Laragon (tidak harus berupa service Windows).
4. Jika root MySQL memakai password:

```powershell
powershell -ExecutionPolicy Bypass -File installer\windows\install.ps1 -RootPass "password-root"
```

5. Jalankan **FacePresence** dari shortcut Desktop atau Start Menu.

Catatan: menjalankan service MySQL dan pemasangan dependensi bisa memerlukan PowerShell sebagai Administrator.

## macOS

1. Ekstrak `FacePresence-macOS-Installer.zip`.
2. Klik dua kali `Install FacePresence.command`.
   - Jika macOS memblokir: klik kanan file → **Open**.
3. Installer membutuhkan **Homebrew** dan akan memasang `php` + `mariadb`.
4. Aplikasi dipasang di `~/Applications/FacePresence`.
5. Buka `http://localhost:8000`.

Jika ingin memasang manual:

```bash
bash installer/macos/install.sh
```

Uninstall:

```bash
bash installer/macos/uninstall.sh
```

## Linux

### Debian/Ubuntu (.deb)

```bash
sudo apt install ./facepresence_1.0.0_all.deb
```

Paket memasang aplikasi di `/opt/facepresence`, membuat service systemd, dan menjalankan setup database. Jika setup otomatis gagal:

```bash
cd /opt/facepresence
sudo php bin/setup.php
sudo systemctl restart facepresence
```

### Universal script

```bash
tar -xzf FacePresence-Linux-Installer.tar.gz
cd FacePresence
sudo bash installer/linux/install.sh
```

Opsi penting:

```bash
sudo bash installer/linux/install.sh \
  --port=8000 \
  --dir=/opt/facepresence \
  --root-pass='password-root'
```

Hentikan service:

```bash
sudo systemctl stop facepresence
```

Uninstall:

```bash
sudo bash installer/linux/uninstall.sh
```

## Docker (Windows/macOS/Linux)

Cara paling konsisten jika Docker sudah tersedia.

1. Pasang Docker Desktop (Windows/macOS) atau Docker Engine (Linux).
2. Ekstrak `FacePresence-Docker-Installer.zip`.
3. Jalankan:
   - Windows: `Install FacePresence.bat`
   - macOS/Linux: `bash "Install FacePresence.sh"`
4. Buka `http://localhost:8080`.

Perintah manual:

```bash
docker compose -f installer/docker/docker-compose.yml up -d --build
```

Menghentikan:

```bash
docker compose -f installer/docker/docker-compose.yml down
```

Menghapus database Docker:

```bash
docker compose -f installer/docker/docker-compose.yml down -v
```

## Jika instalasi Windows gagal

Installer sekarang menampilkan pesan error dan menyimpan log di:

```text
%TEMP%\facepresence-install.log
```

Periksa hal berikut:

1. PHP 8.1+ terpasang dan `php -m` menampilkan `pdo_mysql`.
2. MySQL/MariaDB berjalan di port 3306. Untuk XAMPP/Laragon, nyalakan MySQL
   dari panel aplikasinya.
3. Jika root MySQL memakai password, masukkan saat installer meminta, atau
   jalankan dari PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File installer\windows\install.ps1 -RootPass "password-root"
```

4. Jika pemasangan PHP/MariaDB atau service MySQL gagal, jalankan PowerShell
   sebagai Administrator.

## Login default

- URL: `http://localhost:8000` (native) atau `http://localhost:8080` (Docker)
- Username: `admin`
- Password: `admin123`

**Ganti password default sebelum dipakai produksi.** Gunakan HTTPS jika aplikasi diakses dari jaringan lain.

## Kebutuhan minimum

- PHP 8.1+ dengan ekstensi `pdo_mysql`
- MySQL 8 / MariaDB 10.5+
- Port 8000 (native) atau 8080 (Docker)
- Browser modern dengan kamera untuk mode kiosk
- Koneksi internet untuk memuat model face-api.js dari CDN

## Catatan wajah

Data seed belum memiliki sampel wajah. Daftarkan wajah setiap karyawan melalui menu **Karyawan → Detail → Aktifkan Kamera / Unggah Foto** sebelum memakai kiosk.
