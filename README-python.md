# FacePresence — Aplikasi Absensi Karyawan dengan Pengenalan Wajah

FacePresence adalah aplikasi absensi karyawan lengkap yang berjalan sepenuhnya di
server sendiri (tanpa layanan cloud). Karyawan melakukan absen masuk/pulang dengan
wajah melalui mode kiosk, sementara admin mengelola data karyawan, izin/cuti, dan
laporan dari dashboard web.

Pengenalan wajah menggunakan **OpenCV Haar Cascade** untuk deteksi wajah dan
**LBPH (Local Binary Patterns Histograms)** untuk pengenalan. Model dilatih ulang
otomatis setiap kali ada sampel wajah baru, sehingga tidak memerlukan GPU maupun
koneksi internet.

## Fitur

- **Dashboard** — ringkasan kehadiran hari ini, grafik 7 hari terakhir, distribusi
  karyawan per departemen, dan aktivitas absensi terbaru.
- **Manajemen karyawan** — tambah, ubah, nonaktifkan, hapus, pencarian, dan filter
  departemen/status.
- **Pendaftaran wajah** — ambil 5 sampel langsung dari kamera atau unggah foto;
  sampel ditampilkan sebagai thumbnail dan bisa direset.
- **Mode kiosk** — kamera full-screen, deteksi wajah otomatis tiap ±2 detik,
  suara (Web Speech API), animasi hasil, dan statistik kehadiran hari ini.
- **Absensi otomatis** — absen masuk pada pemindaian pertama, absen pulang pada
  pemindaian berikutnya, deteksi keterlambatan berdasarkan jam kerja + toleransi,
  serta pencegahan absen ganda.
- **Input manual** — koreksi/penambahan absensi oleh admin (mis. mesin bermasalah).
- **Izin, sakit, dan cuti** — pengajuan, persetujuan/penolakan, dan pembuatan baris
  absensi otomatis pada hari kerja yang disetujui.
- **Laporan bulanan** — rekap hadir/terlambat/izin/sakit/cuti/alpha, jam kerja, dan
  persentase kehadiran; ekspor CSV (kompatibel Excel, pemisah `;`).
- **Pengaturan** — nama perusahaan, jam kerja, toleransi keterlambatan, hari kerja,
  zona waktu, ambang pengenalan wajah, pesan kiosk, ubah password, dan latih ulang
  model.

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | Python 3.11+, FastAPI, Uvicorn |
| Database | SQLite via SQLAlchemy 2.x |
| Pengenalan wajah | OpenCV (`opencv-contrib-python-headless`), Haar Cascade + LBPH |
| Frontend | Jinja2, CSS dan JavaScript vanilla (tanpa build step) |
| Sesi admin | Starlette `SessionMiddleware` (cookie HttpOnly, SameSite=Lax) |

## Struktur Proyek

```
.
├── app/
│   ├── main.py               # bootstrap FastAPI, session, static, error handler
│   ├── db.py                 # engine, SessionLocal, direktori data
│   ├── models.py             # Admin, Employee, Attendance, LeaveRequest, Setting
│   ├── security.py           # hash password PBKDF2, sesi admin, flash message
│   ├── face_engine.py        # deteksi + pengenalan wajah, enrollment, training
│   ├── attendance_service.py # check-in/out, izin, dashboard, rekap bulanan
│   ├── settings_service.py   # pengaturan aplikasi dan konversi zona waktu
│   ├── templating.py         # Jinja2 + filter format tanggal Indonesia
│   ├── seed.py               # data demo
│   ├── routers/              # auth, dashboard, employees, kiosk, attendance,
│   │                         # leave, reports, settings
│   ├── static/               # app.css, app.js, enroll.js, kiosk.js
│   └── templates/            # halaman Jinja2
├── tests/                    # test end-to-end dengan pytest + TestClient
├── data/                     # dibuat otomatis: DB, model.yml, faces/, photos/
├── requirements.txt
├── run.sh
└── pytest.ini
```

## Instalasi

```bash
git clone <repo-url> facepresence
cd facepresence

python3 -m venv .venv
source .venv/bin/activate

pip install -r requirements.txt
```

> OpenCV yang dipakai adalah varian **contrib** karena modul `cv2.face` (LBPH)
> hanya tersedia di sana. Jika versi 5.1.0 tidak tersedia untuk platform Anda,
> gunakan `opencv-contrib-python-headless>=4.10`.

## Menjalankan

```bash
./run.sh                 # default 0.0.0.0:8000
PORT=12000 ./run.sh      # port lain
```

### Windows (PowerShell)

`run.sh` hanya untuk Linux/macOS. Di Windows gunakan `run.ps1` atau jalankan
Uvicorn langsung:

```powershell
cd "C:\path\ke\facepresence"
python -m venv .venv
.\.venv\Scripts\Activate.ps1        # jika diblokir: Set-ExecutionPolicy -Scope Process Bypass
pip install -r requirements.txt

python -m app.seed --with-demo-face
.\run.ps1                            # http://localhost:8000
.\run.ps1 -Port 12000                # port lain
```

Tanpa skrip:

```powershell
python -m uvicorn app.main:app --host 127.0.0.1 --port 8000
```

Jika `pip install` gagal pada OpenCV untuk Python 3.14, buat venv dengan Python
3.12/3.13: `py -3.13 -m venv .venv` lalu ulangi instalasi.

Buka `http://localhost:8000`. Akun admin default:

| Username | Password |
| --- | --- |
| `admin` | `admin123` |

**Segera ubah password** melalui menu **Pengaturan → Keamanan Akun**.

### Data demo

```bash
python3 -m app.seed --with-demo-face
```

Perintah ini membuat 8 karyawan, ±140 catatan absensi 30 hari terakhir (termasuk
hari ini), 2 pengajuan izin, dan mendaftarkan wajah demo untuk *Budi Santoso*
menggunakan foto contoh `lena.jpg` dari OpenCV. Untuk mencoba kiosk, unggah foto
yang sama pada halaman detail Budi Santoso atau gunakan gambar tersebut di kiosk.

Tanpa `--with-demo-face`, data karyawan dan absensi tetap dibuat tetapi tidak ada
sampel wajah.

## Alur Penggunaan

1. Login sebagai admin.
2. **Karyawan → Tambah Karyawan**, isi kode dan nama.
3. Pada halaman detail, klik **Aktifkan Kamera**, lalu **Ambil 5 Sampel** (atau
   **Unggah Foto**). Status wajah berubah menjadi *Terdaftar*.
4. Buka **Kiosk Absensi** di perangkat dengan kamera (HTTPS atau localhost).
5. Karyawan menghadapkan wajah → sistem mengenali → absen masuk tercatat.
6. Pemindaian berikutnya (setelah ±1 menit) mencatat absen pulang.
7. Pantau **Dashboard**, **Riwayat Absensi**, dan **Laporan**; ekspor CSV bila perlu.

## Cara Kerja Pengenalan Wajah

1. Gambar dari kamera dikirim sebagai data URL base64 ke `/api/kiosk/recognize`.
2. Gambar diperkecil maksimal 900 px, diubah ke grayscale, dan di-equalize.
3. Haar Cascade mendeteksi wajah. Jika lebih dari satu wajah terdeteksi, absensi
   ditolak agar tidak ada orang lain yang ikut terabsen.
4. Area wajah dinormalisasi ke 200×200 px dan dibandingkan dengan model LBPH.
5. LBPH menghasilkan *distance*; nilai `100 - distance` ditampilkan sebagai
   keyakinan. Wajah dianggap cocok jika `distance ≤ ambang` (default 60).
6. Setiap karyawan menyimpan maksimal 8 sampel; sampel lama diganti otomatis.
7. Model dilatih ulang setiap kali sampel berubah (dan tersedia tombol
   **Latih Ulang Model** di Pengaturan).

Catatan penting:

- Pencahayaan depan yang cukup dan wajah tanpa masker/hiasan berat meningkatkan
  akurasi.
- LBPH ringan dan cepat di CPU, tetapi **bukan** sistem anti-spoofing. Untuk
  produksi dengan risiko tinggi, tambahkan *liveness detection* (mis. kedipan
  mata, depth camera) atau gunakan model embedding seperti FaceNet/ArcFace.
- Ambang 55–70 adalah rentang yang wajar. Turunkan jika orang lain sering
  dikenali salah; naikkan jika karyawan asli sering ditolak.

## Konfigurasi

Variabel lingkungan yang didukung:

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `ATTENDANCE_DATA_DIR` | `./data` | Lokasi database, model, foto, dan sampel wajah |
| `DATABASE_URL` | `sqlite:///<data>/attendance.db` | URL SQLAlchemy (mis. PostgreSQL) |
| `SECRET_KEY` | dibuat otomatis di `data/secret.key` | Kunci tanda tangan cookie sesi |
| `ADMIN_USERNAME` | `admin` | Username admin saat bootstrap pertama |
| `ADMIN_PASSWORD` | `admin123` | Password admin saat bootstrap pertama |
| `HOST` / `PORT` | `0.0.0.0` / `8000` | Dipakai oleh `run.sh` |

Pengaturan jam kerja, zona waktu, dan ambang wajah disimpan di tabel `settings`
dan dapat diubah dari UI tanpa restart.

## Endpoint Utama

| Metode | Path | Keterangan |
| --- | --- | --- |
| GET | `/health` | Health check |
| GET/POST | `/login`, `/logout` | Autentikasi admin |
| GET | `/` | Dashboard |
| GET/POST | `/employees`, `/employees/new` | Daftar & tambah karyawan |
| GET/POST | `/employees/{id}`, `/employees/{id}/edit` | Detail & ubah karyawan |
| POST | `/employees/{id}/toggle`, `/employees/{id}/delete` | Aktif/nonaktif, hapus |
| POST | `/employees/{id}/face` | Simpan sampel wajah (JSON `{images: [...]}`) |
| POST | `/employees/{id}/face/reset` | Hapus semua sampel wajah |
| GET | `/kiosk` | Halaman kiosk |
| POST | `/api/kiosk/recognize` | Kenali wajah & catat absensi |
| GET | `/api/kiosk/status` | Statistik kehadiran kiosk |
| GET/POST | `/attendance`, `/attendance/manual` | Riwayat & input manual |
| GET | `/attendance/export.csv` | Ekspor riwayat CSV |
| GET/POST | `/leave`, `/leave/new` | Daftar & ajukan izin |
| POST | `/leave/{id}/approve`, `/leave/{id}/reject`, `/leave/{id}/delete` | Aksi izin |
| GET | `/reports`, `/reports/export.csv` | Rekap bulanan & ekspor |
| GET/POST | `/settings`, `/settings/password`, `/settings/retrain` | Pengaturan |

Dokumentasi interaktif OpenAPI tersedia di `/docs` dan `/redoc`.

## Pengujian

```bash
python3 -m pytest
```

Test berjalan dengan direktori data sementara sehingga tidak menyentuh `data/`
dan mencakup: autentikasi, CRUD karyawan, pendaftaran wajah, pengenalan di kiosk,
penolakan wajah tak dikenal, input manual + ekspor CSV, persetujuan izin, laporan,
dan penyimpanan pengaturan.

## Troubleshooting

**Kamera tidak muncul / "Requested device not found"**
Browser hanya mengizinkan kamera pada `https://` atau `localhost`. Jika diakses
lewat IP LAN, gunakan reverse proxy HTTPS (Caddy/Nginx) atau buka di mesin yang
sama melalui `http://localhost:8000`. Pastikan izin kamera diberikan dan tidak ada
aplikasi lain yang memakai kamera.

**Wajah tidak terdeteksi saat pendaftaran**
Pastikan wajah menghadap kamera, pencahayaan cukup, dan wajah tidak terlalu kecil.
Coba unggah foto beresolusi lebih tinggi.

**Karyawan asli ditolak berulang kali**
Naikkan **Ambang Pengenalan Wajah** (mis. 65–70), daftarkan ulang wajah dengan
beberapa pose/ekspresi, lalu klik **Latih Ulang Model**.

**Orang lain dikenali sebagai karyawan**
Turunkan ambang (mis. 50–55) dan pastikan setiap karyawan memiliki sampel yang
berbeda. Jangan mendaftarkan foto yang sama untuk beberapa karyawan.

**Lupa password admin**
Hentikan aplikasi, hapus baris pada tabel `admins`, lalu jalankan ulang. Akun admin
akan dibuat kembali dari `ADMIN_USERNAME`/`ADMIN_PASSWORD`.

**Error `ZoneInfoNotFoundError: 'No time zone found with key Asia/Jakarta'`**
Sistem tidak memiliki database zona waktu IANA. Jalankan `pip install tzdata`
(paket ini sudah ada di `requirements.txt`). Sebagai lapisan kedua, aplikasi
memakai offset tetap WIB/WITA/WIT jika `ZoneInfo` tetap tidak tersedia, sehingga
absensi tidak gagal total.

**Reset total data demo**
Hentikan aplikasi, hapus folder `data/`, jalankan `python3 -m app.seed
--with-demo-face`, lalu mulai ulang.

**Backup**
Salin folder `data/` (berisi `attendance.db`, `model.yml`, `faces/`, `photos/`).
Untuk konsistensi, hentikan aplikasi terlebih dahulu.

## Keamanan dan Catatan Produksi

- Password admin di-hash dengan PBKDF2-SHA256 (210.000 iterasi) dan salt acak.
- Sesi memakai cookie HttpOnly + SameSite=Lax; aktifkan HTTPS di produksi.
- Semua halaman admin dilindungi `require_admin`; endpoint kiosk sengaja publik
  agar bisa dipakai di perangkat kiosk.
- Form belum memakai token CSRF eksplisit; SameSite=Lax mengurangi risiko, tetapi
  untuk produksi sebaiknya tambahkan CSRF token dan rate limiting login.
- Untuk multi-admin, audit log, atau integrasi payroll, tambahkan tabel dan peran
  terpisah.
- Foto dan sampel wajah adalah data biometrik. Simpan sesuai kebijakan privasi,
  batasi akses folder `data/`, dan sediakan mekanisme penghapusan data karyawan
  (tombol **Reset Wajah** dan **Hapus Karyawan** sudah menghapus file terkait).

## Lisensi

MIT. Foto contoh `lena.jpg` berasal dari repositori OpenCV dan digunakan hanya
untuk data demo.
