# FacePresence — Absensi Karyawan dengan Pengenalan Wajah (PHP + MySQL)

Aplikasi absensi karyawan lengkap dengan pengenalan wajah. Karyawan melakukan
absen masuk/pulang di mode kiosk, sementara admin mengelola data karyawan,
izin/cuti, laporan, dan pengaturan dari dashboard web.

Versi utama sekarang berjalan di **PHP 8.2+** dengan **MySQL/MariaDB**, dan
pengenalan wajah memakai **OpenCV Haar Cascade + LBPH** melalui jembatan Python.

## Mulai cepat

```bash
cd php
python3 -m pip install -r requirements.txt
php bin/setup.php          # buat database, user, tabel, .env, dan data demo
php bin/check.php          # diagnosa lingkungan
./run.sh
```

Buka `http://localhost:8000` dan login **admin / admin123**.

Di Windows, jalankan `.\run.bat` (tidak terpengaruh execution policy PowerShell).
Jika user root MySQL memakai password:
`php bin/setup.php --root-pass=PASSWORD_ANDA`. Alternatif manual ada di
[php/README.md](php/README.md).

Panduan lengkap (instalasi Windows/Linux, konfigurasi, struktur, endpoint, dan
troubleshooting) ada di **[php/README.md](php/README.md)**.

## Fitur

- Dashboard kehadiran, grafik 7 hari, dan distribusi departemen
- CRUD karyawan, pencarian, filter, aktif/nonaktif
- Pendaftaran wajah dari kamera atau unggah foto (1–8 sampel)
- Kiosk absensi: deteksi wajah otomatis, absen masuk/pulang, anti absen ganda
- Deteksi keterlambatan berdasarkan jam kerja + toleransi
- Input absensi manual oleh admin
- Pengajuan izin/sakit/cuti dan persetujuan otomatis ke absensi
- Laporan bulanan (hadir, terlambat, izin, sakit, cuti, alpha, jam kerja, %)
- Ekspor CSV kompatibel Excel
- Pengaturan jam kerja, hari kerja, zona waktu, ambang wajah, ubah password

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Web | PHP 8.2+ (tanpa framework/Composer) |
| Database | MySQL 8 / MariaDB 10.6+ (PDO) |
| Wajah | OpenCV Haar Cascade + LBPH (Python 3) |
| Frontend | HTML, CSS, JavaScript vanilla |

## Versi Python (legacy)

Versi sebelumnya (FastAPI + SQLAlchemy + SQLite) tetap tersimpan untuk referensi
di folder `app/` dan dokumentasinya di [README-python.md](README-python.md).
Versi PHP adalah yang dijalankan dan dirawat.
