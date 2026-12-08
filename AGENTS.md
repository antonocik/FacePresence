# AGENTS.md — Catatan Proyek FacePresence

Aplikasi absensi karyawan dengan pengenalan wajah. Ada dua versi MySQL di port
**3306**: **PHP penuh** di `php/` dan **HTML + MySQL** di `html/`. Versi Python
legacy (FastAPI + SQLite + OpenCV LBPH) ada di `app/`.

## Versi HTML + MySQL (`html/`)

Frontend HTML/CSS/JavaScript vanilla; data di MySQL melalui API PHP kecil.
face-api.js tetap memproses wajah di browser.

```bash
cd html
cp .env.example .env
php bin/setup.php                 # Linux socket root: sudo php bin/setup.php --host=localhost
php -S 0.0.0.0:8000 -t . router.php
```

- `router.php` — router server PHP; wajib dipakai agar `/api/*` bekerja.
  Hanya `index.html`, `assets/`, dan `downloads/` yang disajikan; `.env`, `bin/`,
  `database/`, dan `api/bootstrap.php` diblokir. `.htaccess` melakukan hal yang
  sama di Apache.
- `/downloads/` — halaman unduhan installer + arsip source
  `facepresence-{all,html,php,python}.zip`. Installer: Windows `.exe`, macOS
  `.zip`, Linux `.deb`/`.tar.gz`, dan Docker universal. Arsip dibuat dari source
  dan tidak boleh memuat `.env`, `data/`, foto, atau database.
- `installer/` — skrip dan build installer lintas OS. Build ulang semua artefak:
  `bash installer/build.sh` (butuh `dpkg-deb`, `makensis`, `zip`, `rsync`).
  Detail ada di `installer/README.md`.
- `api/bootstrap.php` — loader `.env`, PDO MySQL, session, CSRF, helper JSON.
- `api/index.php` — endpoint `health`, `session`, `login`, `logout`, `state`,
  `password`, `kiosk/state`, `kiosk/attendance`.
- `bin/setup.php` — buat database/user/tabel/admin dan tulis `.env`.
- `database/schema.sql` — skema MySQL (`admins`, `employees`, `attendances`,
  `leave_requests`, `settings`, `app_meta`).
- `assets/js/api.js` — klien fetch, cookie same-origin, token CSRF.
- `assets/js/data.js` — state + auth. `init()` memilih mode `local`, `admin`,
  `kiosk`, atau `api-guest`; `save()` mengirim seluruh state ke
  `POST /api/state`. localStorage hanya cache/fallback.
- `assets/js/app.js` — layout, login async, dashboard, router hash, modal, toast.
- `assets/js/{employees,attendance,leave,reports,settings,kiosk}.js` —
  masing-masing mendaftarkan `FP.views`, `FP.init`, `FP.handlers`, `FP.actions`.
  Handler yang mengubah data harus `async` dan `await data.save()`/mutasi.
- Kiosk membuka halaman tanpa login dan memakai `/api/kiosk/state`; absensi
  kiosk ditulis lewat `/api/kiosk/attendance`.
- Jika API tidak tersedia (mis. dibuka lewat `python3 -m http.server`), aplikasi
  jatuh ke localStorage `facepresence.html.v1`; ini fallback, bukan mode utama.
- Kamera memerlukan secure context; gunakan `localhost`, bukan `file://`, bila
  browser memblokir. Upload foto menjadi fallback.
- Video pendaftaran harus terlihat sebelum `startCamera`; elemen video yang
  `hidden` bisa tidak menghasilkan frame di sebagian browser. `startCamera`
  menunggu `videoWidth`/`readyState` sebelum dipakai.
- Deteksi cepat memakai satu pass TinyFaceDetector 320px. Mode `robust` hanya
  menambah pass 416px untuk foto unggahan atau wajah yang agak jauh.
- Kamera memakai 640×480 @24fps dan sampel disimpan 256px JPEG kualitas 0.7
  agar ringan di CPU dan penyimpanan.
- Kiosk memakai mode cepat; mode robust dipakai setiap 3 kali gagal berturut-turut.
- `face.detect` melempar error inference terakhir, bukan menyamarkannya sebagai
  "tidak ada wajah".
- Tidak ada build step. Uji sintaks: `node --check assets/js/*.js` dan
  `php -l api/*.php router.php bin/setup.php`.
- Setup ulang aman: `php bin/setup.php` memakai `CREATE TABLE IF NOT EXISTS` dan
  tidak mengubah password admin yang sudah ada.
- `.env` HTML berisi `DB_NAME=facepresence_html`; jangan commit.
- Saat mengubah state dari UI, jangan panggil `data.save()` tanpa `await`, atau
  request MySQL bisa selesai setelah render berikutnya.

## Perintah PHP + MySQL (`php/`)

Pastikan MySQL/MariaDB berjalan di **port 3306** (`DB_PORT=3306` di `.env`).

```bash
sudo service mariadb start      # Linux; Windows: net start mysql
cd php
php bin/setup.php               # database, user, tabel, .env
php bin/check.php               # diagnosa + port database
php bin/seed.php --with-demo-face
./run.sh                        # http://localhost:8000
```

Windows: `.\run.bat`. Detail ada di `php/README.md`. Endpoint `/health`
mengembalikan `database_port` untuk verifikasi koneksi.

## Perintah Python (legacy)

```bash
pip install -r requirements.txt          # dependensi
python3 -m app.seed --with-demo-face     # data demo + wajah Budi Santoso
./run.sh                                 # server (PORT env, default 8000)
python3 -m pytest                        # 14 test end-to-end
```

Data (DB, `model.yml`, `faces/`, `photos/`, `secret.key`) ada di `data/` dan
diabaikan git. Test memakai `ATTENDANCE_DATA_DIR` sementara dari `tests/conftest.py`.

## Peta Arsitektur Python (legacy)

- `app/main.py` — lifespan: `init_db()`, bootstrap admin, buat `app.state.face_engine`.
  Static di-mount di `/static`; semua error HTML memakai `templates/error.html`.
- `app/db.py` — path data dan engine. `DATABASE_URL` bisa diganti PostgreSQL.
- `app/models.py` — `Admin`, `Employee` (punya `face_label` unik), `Attendance`
  (unik per karyawan+tanggal), `LeaveRequest`, `Setting`.
- `app/face_engine.py` — decode base64 → deteksi Haar → normalisasi 200×200 →
  LBPH. Sampel di `data/faces/<label>/*.png`; model di `data/model.yml`.
- `app/attendance_service.py` — `mark_attendance` (check-in → check-out →
  too_soon/already_done), `apply_leave`, `dashboard_data`, `monthly_report`.
- Router: `auth`, `dashboard`, `employees`, `kiosk`, `attendance`, `leave`,
  `reports`, `settings`.

## Konvensi & Jebakan

- **Path static relatif** (`/static/...`), jangan `url_for('static')`: di balik
  reverse proxy `url_for` menghasilkan host internal (`127.0.0.1`) dan CSS gagal
  dimuat.
- **Zona waktu**: semua waktu bisnis memakai `now_local(settings)`
  (`Asia/Jakarta` default) dan disimpan naive. Jangan pakai `datetime.utcnow()`
  atau `date.today()` untuk logika absensi/laporan; `decided_at` memakai UTC naive.
- **Urutan seed**: karyawan → izin (membuat baris absensi) → absensi (melewati
  tanggal yang sudah ada). Jangan dibalik, atau izin bentrok dengan absensi wajah.
- **Ambang LBPH**: `distance <= recognition_threshold` (default 60). Skor
  keyakinan = `100 - distance`. Wajah ganda ditolak (`multiple_faces`).
- **Enrollment**: maksimal 8 sampel per karyawan; sampel tertua dipangkas.
  `face_label` dialokasikan saat karyawan dibuat (`max+1`).
- **Kiosk** bersifat publik; jangan menambahkan data sensitif ke respons
  `/api/kiosk/*`.
- **Label hari** di UI memakai `HARI` / `HARI_SINGKAT` dari `templating.py`,
  bukan `strftime('%a')` (locale server Inggris).
- Template `settings.html` memakai grid `items-start`; dashboard sengaja
  stretch agar kartu grafik dan kartu departemen sama tinggi.
- Test pengenalan wajah mengunduh `lena.jpg`; jika offline test tersebut
  di-skip, bukan gagal.

## Status

Versi PHP penuh dan HTML + MySQL sama-sama berjalan dengan database
MySQL/MariaDB di port 3306. Versi HTML + MySQL sudah diuji: setup database,
login session + CSRF, seed data demo, CRUD karyawan, perubahan password,
kiosk state publik, dan penyimpanan absensi kiosk. Pengenalan wajah face-api.js
tetap diproses di browser; descriptor dan sampel disimpan ke MySQL.

Ide lanjutan: liveness detection, sinkronisasi parsial (saat ini simpan state
penuh), penyimpanan terpusat multi-cabang, dan audit log.
