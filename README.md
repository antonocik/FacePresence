# FacePresence — Absensi Karyawan dengan Pengenalan Wajah

Aplikasi absensi karyawan lengkap dengan pengenalan wajah. Karyawan melakukan
absen masuk/pulang di mode kiosk, sementara admin mengelola data karyawan,
izin/cuti, laporan, dan pengaturan dari dashboard web.

Tersedia dua versi yang memakai **MySQL/MariaDB di port 3306**:

- **PHP penuh** di folder `php/` — server-rendered PHP, pengenalan wajah OpenCV
  Haar Cascade + LBPH melalui jembatan Python.
- **HTML + MySQL** di folder `html/` — frontend HTML/CSS/JavaScript vanilla,
  API PHP kecil, dan pengenalan wajah face-api.js di browser. Panduan:
  [html/README.md](html/README.md).

## Mulai cepat (MySQL port 3306)

1. Pastikan MySQL/MariaDB berjalan di port 3306.

   Linux:

   ```bash
   sudo service mariadb start        # atau: sudo service mysql start
   mysqladmin -h 127.0.0.1 -P 3306 -u root ping
   ```

   Windows (XAMPP/MySQL Service):

   ```bat
   net start mysql
   ```

2. Siapkan database, tabel, `.env`, dan data demo:

   ```bash
   cd php
   cp .env.example .env
   php bin/setup.php
   php bin/check.php
   php bin/seed.php --with-demo-face
   ```

3. Jalankan aplikasi:

   ```bash
   ./run.sh
   ```

   Windows: `.\run.bat`

Buka `http://localhost:8000` dan login **admin / admin123**.

Konfigurasi koneksi ada di `php/.env`:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=facepresence
DB_USER=facepresence
DB_PASS=facepresence123
```

Cek kesehatan koneksi:

```bash
curl http://localhost:8000/health
# {"status":"ok",...,"database":"mysql","database_port":3306}
```

Panduan lengkap ada di **[php/README.md](php/README.md)**.

## Versi HTML + MySQL (ringan)

Frontend tetap HTML/CSS/JavaScript vanilla, tetapi data disimpan di MySQL melalui
API PHP. Cocok untuk tampilan ringan yang datanya terpusat.

```bash
cd html
cp .env.example .env
php bin/setup.php
php -S 0.0.0.0:8000 -t . router.php
```

Buka `http://localhost:8000`, login **admin / admin123**. Cek koneksi:

```bash
curl http://localhost:8000/api/health
# {"ok":true,"app":"FacePresence HTML","database":"mysql","database_port":3306,...}
```

Panduan lengkap ada di **[html/README.md](html/README.md)**.

## Fitur

- Dashboard kehadiran, grafik 7 hari, dan distribusi departemen
- CRUD karyawan, pencarian, filter, aktif/nonaktif
- Pendaftaran wajah dari kamera atau unggah foto (hingga 8 sampel di PHP, 5 di HTML)
- Kiosk absensi: deteksi wajah, absen masuk/pulang, anti absen ganda
- Deteksi keterlambatan berdasarkan jam kerja + toleransi
- Input absensi manual oleh admin
- Pengajuan izin/sakit/cuti dan persetujuan otomatis ke absensi
- Laporan bulanan (hadir, terlambat, izin, sakit, cuti, alpha, jam kerja, %)
- Ekspor CSV kompatibel Excel
- Pengaturan jam kerja, hari kerja, zona waktu, ambang wajah, ubah password

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Web | PHP 8.2+ (tanpa framework/Composer), HTML, CSS, JavaScript vanilla |
| Database | MySQL 8 / MariaDB 10.6+ via PDO, port **3306** |
| Sesi & keamanan | PHP session, CSRF token, `password_hash` bcrypt |
| Wajah | OpenCV Haar Cascade + LBPH (Python 3) |
| Model | `php/storage/model.yml`, dilatih ulang otomatis saat pendaftaran |

## Unduhan & installer

Jalankan versi HTML + MySQL lalu buka `/downloads/` untuk installer dan paket source.

Installer siap pakai:

- `FacePresence-Setup-Windows.exe` — Windows (NSIS)
- `FacePresence-macOS-Installer.zip` — macOS (Homebrew)
- `facepresence_1.0.0_all.deb` — Debian/Ubuntu
- `FacePresence-Linux-Installer.tar.gz` — Linux universal
- `FacePresence-Docker-Installer.zip` — Windows/macOS/Linux via Docker
- `FacePresence-Installer-All.zip` — semua installer + checksum
- `FacePresence-Complete-All.zip` — semua installer + semua source dalam satu unduhan

Paket source:

- `facepresence-all.zip` — semua versi
- `facepresence-html.zip` — HTML + MySQL
- `facepresence-php.zip` — PHP + MySQL
- `facepresence-python.zip` — Python legacy

Panduan installer lengkap ada di [installer/README.md](installer/README.md).
Arsip tidak menyertakan `.env`, database, atau data absensi.

## Versi lain

- **HTML + MySQL** di folder `html/` — frontend vanilla, API PHP, data di
  MySQL port 3306, pengenalan wajah face-api.js. Dokumentasi:
  [html/README.md](html/README.md).
- **Python legacy** di folder `app/` — FastAPI + SQLAlchemy + SQLite.
  Dokumentasi: [README-python.md](README-python.md).
