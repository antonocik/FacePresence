# AGENTS.md — Catatan Proyek FacePresence

Aplikasi absensi karyawan dengan pengenalan wajah. Versi utama sekarang **PHP
8.2 + MySQL/MariaDB** di `php/`; database berjalan di port **3306**. Versi pure
HTML/CSS/JavaScript ada di `html/` (localStorage + face-api.js, tanpa backend);
versi Python legacy (FastAPI + SQLite + OpenCV LBPH) ada di `app/`.

## Versi Pure HTML (`html/`)

```bash
cd html
python3 -m http.server 8000      # atau buka index.html langsung
```

- `index.html` memuat CSS/JS lokal dan face-api.js dari CDN jsDelivr.
- `assets/js/data.js` — seed demo, localStorage (`facepresence.html.v1`),
  helper tanggal, operasi absensi/izin.
- `assets/js/face.js` — pemuatan model, deteksi, kamera, jarak descriptor.
- `assets/js/app.js` — layout, login, dashboard, router hash, modal, toast.
- `assets/js/{employees,attendance,leave,reports,settings,kiosk}.js` —
  masing-masing mendaftarkan `FP.views`, `FP.init`, `FP.handlers`, `FP.actions`.
- Kamera memerlukan secure context; gunakan `localhost`, bukan `file://`, bila
  browser memblokir. Upload foto menjadi fallback.
- Video pendaftaran harus terlihat sebelum `startCamera`; elemen video yang
  `hidden` bisa tidak menghasilkan frame di sebagian browser. `startCamera`
  menunggu `videoWidth`/`readyState` sebelum dipakai.
- Deteksi cepat memakai satu pass TinyFaceDetector 320px. Mode `robust` hanya
  menambah pass 416px untuk foto unggahan atau wajah yang agak jauh.
- Kamera memakai 640×480 @24fps dan sampel disimpan 256px JPEG kualitas 0.7
  agar ringan di CPU dan localStorage.
- Kiosk memakai mode cepat; mode robust dipakai setiap 3 kali gagal berturut-turut.
- `face.detect` melempar error inference terakhir, bukan menyamarkannya sebagai
  "tidak ada wajah".
- Tidak ada build step. Uji sintaks: `node --check assets/js/*.js`.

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

Versi PHP + MySQL adalah versi utama: login, dashboard, CRUD karyawan,
pendaftaran wajah (kamera/upload), kiosk, absensi manual, izin/cuti, laporan,
CSV, dan pengaturan. Database MySQL/MariaDB berjalan di port 3306; koneksi,
tabel, seed, dan pengenalan wajah OpenCV sudah diuji end-to-end.

Versi pure HTML tetap tersedia sebagai alternatif tanpa backend. Ide lanjutan:
liveness detection, penyimpanan terpusat multi-cabang, dan audit log.
