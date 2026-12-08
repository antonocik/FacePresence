# FacePresence (PHP + MySQL)

Aplikasi absensi karyawan lengkap dengan pengenalan wajah. Backend dan seluruh
halaman ditulis dengan **PHP 8.2+** dan data disimpan di **MySQL/MariaDB**.
Pengenalan wajah tetap memakai **OpenCV Haar Cascade + LBPH** melalui jembatan
Python (`bin/face_cli.py`) yang dipanggil dari PHP.

Fitur: dashboard, CRUD karyawan, pendaftaran wajah (kamera/unggah foto), kiosk
absen masuk/pulang, deteksi terlambat, pencegahan absen ganda, input manual,
izin/sakit/cuti, laporan bulanan + ekspor CSV, pengaturan jam kerja, ubah
password, dan latih ulang model wajah.

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Web | PHP 8.2+ (tanpa framework, tanpa Composer) |
| Database | MySQL 8 / MariaDB 10.6+ via PDO |
| Sesi & keamanan | PHP session, CSRF token, `password_hash` (bcrypt) |
| Wajah | OpenCV Haar Cascade + LBPH (Python 3) |
| Aset | HTML/CSS/JS vanilla |

## Kebutuhan

- PHP 8.2 atau lebih baru dengan ekstensi **pdo_mysql** dan **mbstring**
- MySQL 8 / MariaDB 10.6 (server berjalan)
- Python 3.10+ dengan `opencv-contrib-python-headless` dan `numpy`
- Kamera pada perangkat kiosk (browser Chrome/Edge/Firefox)

Cek PHP:

```bash
php -v
php -m | grep -Ei "pdo_mysql|mbstring"
```

## Struktur

```
php/
├── public/               # document root
│   ├── index.php         # front controller + routing
│   ├── router.php        # router untuk php -S
│   └── static/           # css, js, unduhan
├── src/
│   ├── bootstrap.php     # .env, autoload, sesi, timezone
│   ├── Database.php      # koneksi PDO + helper query
│   ├── Auth.php          # login/sesi admin
│   ├── Router.php        # router regex
│   ├── FaceEngine.php    # pemanggil Python via proc_open
│   ├── AttendanceService.php
│   ├── helpers.php       # render, CSRF, format tanggal, settings
│   └── Controllers/
├── views/                # template PHP
├── bin/
│   ├── face_cli.py       # jembatan JSON stdin/stdout
│   ├── face_engine.py    # OpenCV Haar + LBPH
│   └── seed.php          # data demo + admin
├── database/
│   ├── setup.sql         # buat database + user
│   └── schema.sql        # tabel
├── storage/              # sampel wajah, foto, model.yml (tidak di-commit)
├── config.php
├── .env.example
├── requirements.txt      # dependensi Python untuk wajah
├── run.sh
└── run.ps1
```

## Instalasi (Linux/macOS)

```bash
cd php

# 1. Database (jalankan sebagai root MySQL)
mysql -u root -p < database/setup.sql
mysql -u facepresence -pfacepresence123 facepresence < database/schema.sql

# 2. Konfigurasi
cp .env.example .env
# edit .env bila password/host database berbeda

# 3. Dependensi pengenalan wajah
python3 -m pip install -r requirements.txt

# 4. Data demo + akun admin (opsional tapi disarankan)
php bin/seed.php --with-demo-face

# 5. Jalankan
./run.sh                 # http://localhost:8000
PORT=12000 ./run.sh      # port lain
```

Buka `http://localhost:8000`, login **admin / admin123**.

Alternatif satu perintah untuk database + `.env` + seed:

```bash
php bin/setup.php                  # root tanpa password
php bin/setup.php --root-pass=xxx  # root dengan password
php bin/check.php                  # diagnosa lingkungan
```

## Instalasi (Windows PowerShell)

1. Pasang PHP 8.2+ (mis. dari windows.php.net) dan aktifkan di `php.ini`:
   `extension=pdo_mysql` serta `extension=mbstring`. Pastikan `php` ada di `PATH`.
2. Pasang MySQL/MariaDB, lalu dari folder `php`:

```powershell
cd C:\path\ke\php

# dependensi pengenalan wajah
python -m pip install -r requirements.txt

# buat database, user, tabel, .env, dan data demo sekaligus
php bin\setup.php
# jika user root MySQL memakai password:
php bin\setup.php --root-pass=PASSWORD_ANDA

# periksa hasil setup
php bin\check.php

.\run.bat                 # cara termudah (tanpa execution policy)
.\run.ps1                 # http://localhost:8000
.\run.ps1 -Port 12000
```

Jika `run.ps1` diblokir kebijakan PowerShell, gunakan `run.bat`, atau jalankan:

```powershell
powershell -ExecutionPolicy Bypass -File .\run.ps1
```

Atau tanpa skrip sama sekali:

```powershell
php -S localhost:8000 -t public public\router.php
```

`bin\setup.php` membuat user MySQL untuk `localhost`, `127.0.0.1`, dan `%`,
menyamakan password, mengimpor schema, menulis `.env`, lalu menjalankan seed.

> Gunakan `localhost`/`127.0.0.1` di browser agar kamera diizinkan. `0.0.0.0`
> hanya untuk alamat bind server, bukan URL.

## Konfigurasi `.env`

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `DB_HOST` | `127.0.0.1` | Host MySQL |
| `DB_PORT` | `3306` | Port MySQL |
| `DB_NAME` | `facepresence` | Nama database |
| `DB_USER` | `facepresence` | User database |
| `DB_PASS` | `facepresence123` | Password database |
| `APP_DATA_DIR` | `./storage` | Lokasi sampel wajah/foto/model |
| `PYTHON_BIN` | `python3` | Perintah Python (Windows: `python`) |
| `APP_DEBUG` | `0` | `1` untuk menampilkan detail error |

Untuk produksi Apache/Nginx, arahkan document root ke folder `public/`.
`public/.htaccess` sudah berisi aturan rewrite ke `index.php`.

## Database

Secara default aplikasi terhubung ke `127.0.0.1:3306` dengan database
`facepresence`. Pastikan server MySQL/MariaDB benar-benar mendengarkan port itu:

```bash
ss -ltnp | grep 3306
mysqladmin -h 127.0.0.1 -P 3306 -u facepresence -pfacepresence123 ping
curl http://localhost:8000/health
```

Respons `/health` memuat `"database":"mysql"` dan `"database_port":3306`.
Menu **Pengaturan → Informasi** juga menampilkan host, port, dan nama database.

| Tabel | Isi |
| --- | --- |
| `admins` | Akun administrator (hash bcrypt) |
| `employees` | Data karyawan + `face_label` unik |
| `attendances` | Absensi harian (unik per karyawan+tanggal) |
| `leave_requests` | Pengajuan izin/sakit/cuti |
| `settings` | Pengaturan aplikasi (key-value) |

## Cara kerja pengenalan wajah

1. Browser mengirim frame (data URL base64) ke `POST /api/kiosk/recognize`.
2. PHP memanggil `bin/face_cli.py` lewat `proc_open`, menulis payload JSON ke stdin.
3. Python mendeteksi wajah (Haar Cascade), menyamakan ukuran 200x200, lalu
   mengenali dengan model LBPH (`storage/model.yml`).
4. Bila jarak ≤ ambang pengenalan, PHP mencatat absensi dan mengembalikan data
   karyawan + status masuk/pulang.

Sampel pendaftaran disimpan di `storage/faces/<face_label>/*.png`, foto profil di
`storage/photos/<face_label>.jpg`, dan model dilatih ulang otomatis setiap ada
sampel baru.

## Endpoint utama

| Metode | Path | Fungsi |
| --- | --- | --- |
| GET/POST | `/login`, `/logout` | Autentikasi admin |
| GET | `/` | Dashboard |
| GET/POST | `/employees`, `/employees/new` | Daftar/tambah karyawan |
| GET/POST | `/employees/{id}`, `/employees/{id}/edit` | Detail/ubah karyawan |
| POST | `/employees/{id}/face` | Simpan sampel wajah (JSON) |
| GET | `/employees/{id}/photo`, `/employees/{id}/face/samples/{n}` | Foto & sampel |
| GET | `/kiosk` | Layar kiosk |
| GET | `/api/kiosk/status` | Statistik kiosk |
| POST | `/api/kiosk/recognize` | Pengenalan + absensi (JSON) |
| GET | `/attendance` | Riwayat absensi |
| POST | `/attendance/manual` | Input manual |
| GET | `/attendance/export.csv` | Ekspor absensi |
| GET | `/leave` | Izin & cuti |
| GET | `/reports`, `/reports/export.csv` | Laporan bulanan |
| GET/POST | `/settings` | Pengaturan |
| GET | `/health` | Health check |

## Troubleshooting

**`SQLSTATE[HY000] [2002] Connection refused`** — server MySQL belum berjalan.
Jalankan `sudo service mariadb start` (Linux) atau service MySQL di Windows.

**`could not find driver`** — ekstensi `pdo_mysql` belum aktif. Pasang
`php-mysql` (Linux) atau aktifkan `extension=pdo_mysql` di `php.ini`.

**Kamera tidak dapat diakses** — buka lewat `https://` atau `localhost`.
Periksa izin kamera di browser dan pastikan tidak dipakai aplikasi lain.

**`Wajah tidak terdeteksi`** — pastikan pencahayaan cukup, wajah menghadap
kamera, dan tidak memakai masker. Untuk unggah foto, gunakan foto wajah yang jelas.

**`Mesin pengenalan wajah tidak dapat dijalankan`** — cek `PYTHON_BIN` dan
pastikan `python3 -c "import cv2; print(cv2.__version__)"` berhasil. Modul
`cv2.face` hanya tersedia pada paket `opencv-contrib-python-headless`. Pastikan
juga `proc_open` tidak ada di `disable_functions` pada `php.ini`.

**Python tidak ditemukan (Windows)** — jalankan `python --version`. Jika tidak
dikenali, coba `py --version`, lalu isi `.env` dengan `PYTHON_BIN=py`.

**419 Sesi kedaluwarsa** — token CSRF hilang/kedaluwarsa. Muat ulang halaman.

**`run.ps1 cannot be loaded ... is not digitally signed`** — kebijakan eksekusi
PowerShell. Gunakan `.\run.bat`, atau:

```powershell
powershell -ExecutionPolicy Bypass -File .\run.ps1
```

Bisa juga sekali saja: `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned`
lalu `Unblock-File .\run.ps1`. Menjalankan langsung juga bisa:
`php -S localhost:8000 -t public public\router.php`.

**`SQLSTATE[HY000] [1045] Access denied for user 'facepresence'`** — user atau
password MySQL tidak cocok. Jalankan:

```bash
php bin/setup.php --root-pass=PASSWORD_ROOT
```

Skrip ini membuat ulang user `facepresence` untuk `localhost`, `127.0.0.1`, dan
`%`, menyamakan password, lalu memperbarui `.env`. Pastikan juga MySQL yang
berjalan adalah instance yang sama (mis. XAMPP vs service MySQL Windows).

**`session_start(): Session ID is too long or contains illegal characters`** —
cookie sesi lama/tidak valid. Versi terbaru membersihkan cookie otomatis. Jika
masih muncul, hapus cookie `facepresence_session` di browser, lalu jalankan
`php bin/check.php` untuk memastikan folder session dapat ditulis.

**Halaman "Database belum siap"** — MySQL belum berjalan atau `.env` belum
cocok. Ikuti langkah pada halaman tersebut, lalu klik **Coba lagi**.

**Jam tidak sesuai** — atur `timezone` di menu Pengaturan (default
`Asia/Jakarta`).

## Keamanan

- Ganti password `admin` setelah login pertama (menu Pengaturan).
- Ganti password database pada `database/setup.sql` dan `.env`.
- Jalankan di balik HTTPS saat diakses publik.
- Jangan menaruh folder `storage/` atau `.env` di document root publik.
