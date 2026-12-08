# FacePresence — Versi HTML + MySQL

Aplikasi absensi karyawan dengan pengenalan wajah. Tampilan memakai **HTML, CSS,
dan JavaScript vanilla**; data disimpan di **MySQL/MariaDB** melalui API PHP
kecil di folder `api/`. Pengenalan wajah tetap diproses lokal di browser dengan
[face-api.js](https://github.com/justadudewhohacks/face-api.js).

Versi ini cocok bila Anda ingin tampilan ringan tanpa framework, tetapi data
tetap terpusat dan bisa dibuka dari beberapa perangkat.

## Persyaratan

- PHP 8.1+ dengan ekstensi `pdo_mysql`
- MySQL 8 atau MariaDB 10.6+ berjalan di port **3306**
- Browser modern (Chrome, Edge, Firefox, Safari)
- Koneksi internet saat pertama kali memuat model face-api.js dari CDN

## Mulai cepat

1. Pastikan MySQL/MariaDB berjalan di port 3306.

   ```bash
   sudo service mariadb start        # Linux
   mysqladmin -h 127.0.0.1 -P 3306 -u root ping
   ```

   Windows (XAMPP/MySQL Service):

   ```bat
   net start mysql
   ```

2. Siapkan database, tabel, akun admin, dan `.env`.

   ```bash
   cd html
   cp .env.example .env
   php bin/setup.php
   ```

   Di Linux, jika `root` MySQL memakai autentikasi socket (umum pada MariaDB):

   ```bash
   sudo php bin/setup.php --host=localhost
   ```

   Jika user `root` MySQL memakai password:

   ```bash
   php bin/setup.php --root-pass=PASSWORD_ROOT
   ```

   Opsi lain: `--host=`, `--port=`, `--db=`, `--app-user=`, `--app-pass=`,
   `--admin-user=`, `--admin-pass=`.

3. Jalankan server PHP dengan router agar endpoint `/api/*` bekerja.

   ```bash
   php -S 0.0.0.0:8000 -t . router.php
   ```

   Windows:

   ```bat
   php -S 0.0.0.0:8000 -t . router.php
   ```

4. Buka `http://localhost:8000`, lalu login **admin / admin123**.

Cek koneksi database:

```bash
curl http://localhost:8000/api/health
# {"ok":true,"app":"FacePresence HTML","database":"mysql","database_port":3306,...}
```

> Jangan memakai `python3 -m http.server` untuk versi ini. Server statis tidak
> menjalankan PHP, sehingga API MySQL tidak tersedia. Aplikasi akan jatuh ke
> mode localStorage sebagai fallback.

## Paket unduhan

Saat server berjalan, buka `http://localhost:8000/downloads/` untuk installer
dan paket source.

Installer:

- `FacePresence-Setup-Windows.exe` — Windows
- `FacePresence-macOS-Installer.zip` — macOS
- `facepresence_1.0.0_all.deb` — Debian/Ubuntu
- `FacePresence-Linux-Installer.tar.gz` — Linux universal
- `FacePresence-Docker-Installer.zip` — Docker untuk semua OS
- `FacePresence-Installer-All.zip` — semua installer + checksum
- `FacePresence-Complete-All.zip` — semua installer + semua source dalam satu unduhan

Source:

- `facepresence-all.zip` — semua versi (HTML + MySQL, PHP + MySQL, Python legacy)
- `facepresence-html.zip` — versi HTML + MySQL ini
- `facepresence-php.zip` — versi PHP + MySQL
- `facepresence-python.zip` — versi Python legacy

Panduan lengkap: [`installer/README.md`](../installer/README.md).

Arsip hanya berisi kode sumber dan dokumentasi. File `.env`, database, foto
absensi, dan data pribadi tidak disertakan.

## Konfigurasi `.env`

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=facepresence_html
DB_USER=facepresence
DB_PASS=facepresence123
APP_DEBUG=0
```

- `APP_DEBUG=1` menampilkan detail error API. Matikan di produksi.
- `.env` berisi kredensial dan sudah masuk `.gitignore`. Jangan commit.
- Ganti password database dan password admin sebelum dipakai produksi.

## Fitur

- Dashboard kehadiran, grafik 7 hari, distribusi departemen
- CRUD karyawan, pencarian, filter, aktif/nonaktif
- Pendaftaran wajah dari kamera atau unggah foto (hingga 5 sampel)
- Kiosk absensi: deteksi wajah, absen masuk/pulang, anti absen ganda
- Deteksi keterlambatan dari jam kerja + toleransi
- Input absensi manual oleh admin
- Pengajuan izin/sakit/cuti dan persetujuan otomatis ke absensi
- Laporan bulanan dan ekspor CSV
- Pengaturan jam kerja, hari kerja, zona waktu, ambang wajah, ubah password
- Ekspor/impor backup JSON

## Alur singkat

1. Login `admin` / `admin123`.
2. Buka **Karyawan → Tambah Karyawan**.
3. Di halaman detail, aktifkan kamera lalu **Ambil Sampel**, atau **Unggah Foto**.
4. Buka **Kiosk Absensi**, izinkan kamera, dan hadapkan wajah.
5. Absen masuk/pulang tercatat otomatis ke MySQL.

Jika kamera tidak tersedia, kiosk menyediakan tombol **Unggah Foto**.

## Penyimpanan data

Data utama ada di database MySQL:

| Tabel | Isi |
| --- | --- |
| `admins` | Akun admin, password bcrypt (`password_hash`) |
| `employees` | Data karyawan, foto, descriptor wajah, sampel |
| `attendances` | Absensi harian, unik per karyawan + tanggal |
| `leave_requests` | Pengajuan izin/sakit/cuti |
| `settings` | Pengaturan aplikasi (key/value JSON) |
| `app_meta` | Metadata, termasuk penanda data demo sudah di-seed |

- Descriptor wajah dan sampel foto disimpan sebagai JSON di kolom `LONGTEXT`.
- Setiap perubahan dari panel admin dikirim ke `POST /api/state` dan ditulis
  dalam satu transaksi. localStorage hanya dipakai sebagai cache/fallback.
- Login admin diverifikasi di server; sesi memakai cookie PHP dan token CSRF.
- Kiosk memakai endpoint publik terbatas: hanya karyawan aktif, absensi hari
  ini, dan pengaturan yang diperlukan.

## API

| Metode | Endpoint | Keterangan |
| --- | --- | --- |
| GET | `/api/health` | Cek koneksi MySQL |
| GET | `/api/session` | Status login + CSRF token |
| POST | `/api/login` | Login admin |
| POST | `/api/logout` | Hapus sesi |
| GET | `/api/state` | Ambil seluruh data (perlu login) |
| POST | `/api/state` | Simpan seluruh data (perlu login + CSRF) |
| POST | `/api/password` | Ubah password admin |
| GET | `/api/kiosk/state` | Data publik kiosk |
| POST | `/api/kiosk/attendance` | Catat absensi dari kiosk |

## Pengenalan wajah

- Model diunduh dari CDN jsDelivr saat pertama kali dipakai:
  `face-api.js` + model TinyFaceDetector, FaceLandmark68, dan FaceRecognition.
- Diperlukan koneksi internet saat memuat model. Setelah di-cache browser,
  pemuatan berikutnya biasanya lebih cepat.
- Ambang default `0.50`. Nilai lebih kecil = lebih ketat.
- Hasil terbaik: pencahayaan cukup, wajah menghadap kamera, tanpa masker.
- Deteksi cepat memakai satu pass TinyFaceDetector 320px; mode robust 416px
  dipakai untuk foto unggahan atau wajah yang agak jauh.
- Sampel disimpan 256px JPEG kualitas 0.7 agar ringan.

## Keamanan

- Ganti password default `admin123` melalui **Pengaturan → Ubah Password**.
- Gunakan HTTPS di produksi. Cookie sesi dan data absensi tidak boleh lewat
  HTTP biasa.
- Jangan menaruh `.env` di web root publik atau membagikannya. `router.php`
  hanya menyajikan `index.html` dan folder `assets/`; file `.env`, `bin/`,
  `database/`, dan `api/bootstrap.php` tidak bisa diakses lewat HTTP. Untuk
  Apache, `.htaccess` di folder ini juga memblokir file sensitif tersebut.
- Endpoint kiosk bersifat publik agar karyawan bisa absen tanpa login. Jangan
  menambahkan data sensitif ke respons kiosk.
- Server PHP bawaan (`php -S`) hanya untuk pengembangan. Untuk produksi gunakan
  Apache/Nginx + PHP-FPM, HTTPS, dan backup database rutin.
- Panel admin memakai session + CSRF. Tetap batasi akses jaringan ke panel admin
  bila memungkinkan.

## Struktur

```
index.html
.htaccess               proteksi file sensitif untuk Apache
router.php              router server PHP untuk /api/*
api/
  bootstrap.php         koneksi PDO, session, helper JSON/CSRF
  index.php             endpoint REST
bin/
  setup.php             buat database/user/tabel/admin + .env
database/
  schema.sql            skema MySQL
downloads/              halaman unduhan + arsip zip source
assets/
  css/app.css
  js/api.js             klien fetch API + CSRF
  js/data.js            state, auth, seed, operasi data (MySQL/local fallback)
  js/face.js            pemuatan model, deteksi, kamera, jarak descriptor
  js/app.js             layout, login, dashboard, router
  js/employees.js       karyawan + pendaftaran wajah
  js/attendance.js      riwayat + absensi manual + CSV
  js/leave.js           izin/cuti
  js/reports.js         laporan bulanan + CSV
  js/settings.js        pengaturan + backup
  js/kiosk.js           kiosk + pengenalan wajah
```

## Troubleshooting

**`/api/health` 404 atau mengembalikan HTML**
Jalankan lewat `php -S 0.0.0.0:8000 -t . router.php`, bukan server statis.
Pastikan `router.php` ada di folder yang sama dengan `index.html`.

**`Tidak dapat terhubung ke server MySQL`**
Pastikan server PHP berjalan, MySQL hidup di port 3306, dan `.env` benar. Cek
`curl http://localhost:8000/api/health`. Jika error 500, jalankan
`php bin/setup.php` dan lihat log PHP.

**Login berhasil tetapi data tidak muncul**
Pastikan Anda membuka origin yang sama (jangan campur `localhost` dan
`127.0.0.1`). Cookie sesi tidak berlaku lintas origin. Cek juga tabel
`employees` di database.

**Sesi hilang setelah refresh**
Browser memblokir cookie, atau server PHP tidak menyimpan sesi. Gunakan origin
yang konsisten dan pastikan folder sesi PHP dapat ditulis.

**Kamera tidak dapat diakses**
Buka lewat `http://localhost` atau HTTPS, izinkan kamera di browser, tutup
aplikasi lain yang memakai kamera, lalu muat ulang. Gunakan **Unggah Foto**
sebagai alternatif.

**Wajah tidak terdeteksi saat pendaftaran**
Pastikan pratinjau kamera menampilkan gambar, wajah berada di dalam panduan,
jarak sekitar 30–60 cm, dan cahaya datang dari depan. Jika tetap gagal, gunakan
**Unggah Foto** dengan foto wajah yang terang dan menghadap kamera.

**Data hilang setelah ganti browser/perangkat**
Data tersimpan di MySQL, bukan di browser. Pastikan perangkat terhubung ke
server yang sama dan login memakai akun admin. Jika memakai fallback
localStorage, ekspor backup secara berkala.

**Tampilan berantakan setelah update**
Muat ulang dengan `Ctrl+F5` agar CSS/JS terbaru terpakai.
