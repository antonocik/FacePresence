# AGENTS.md — Catatan Proyek FacePresence

Aplikasi absensi karyawan dengan pengenalan wajah. FastAPI + SQLite + OpenCV LBPH,
frontend Jinja2/CSS/JS tanpa build step.

## Perintah Penting

```bash
pip install -r requirements.txt          # dependensi
python3 -m app.seed --with-demo-face     # data demo + wajah Budi Santoso
./run.sh                                 # server (PORT env, default 8000)
python3 -m pytest                        # 14 test end-to-end
```

Data (DB, `model.yml`, `faces/`, `photos/`, `secret.key`) ada di `data/` dan
diabaikan git. Test memakai `ATTENDANCE_DATA_DIR` sementara dari `tests/conftest.py`.

## Peta Arsitektur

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

Fitur inti selesai dan terverifikasi end-to-end (login, CRUD, enrollment,
kiosk check-in/out, izin, laporan, CSV, pengaturan). Ide lanjutan: CSRF token,
rate limit login, liveness detection, dukungan PostgreSQL, dan audit log.
