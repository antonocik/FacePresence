# FacePresence — Absensi Karyawan dengan Pengenalan Wajah

Aplikasi absensi karyawan lengkap dengan pengenalan wajah. Karyawan melakukan
absen masuk/pulang di mode kiosk, sementara admin mengelola data karyawan,
izin/cuti, laporan, dan pengaturan dari dashboard web.

Versi utama sekarang **pure HTML + CSS + JavaScript**: tanpa PHP, tanpa MySQL,
dan tanpa proses backend. Data disimpan di `localStorage` browser, sedangkan
pengenalan wajah diproses lokal memakai **face-api.js**.

## Mulai cepat (pure HTML)

Buka `html/index.html` langsung, atau jalankan server statis agar kamera bekerja
lebih andal:

```bash
cd html
python3 -m http.server 8000
```

Windows:

```bat
cd html
python -m http.server 8000
```

Buka `http://localhost:8000` dan login **admin / admin123**.

Panduan lengkap ada di **[html/README.md](html/README.md)**.

## Fitur

- Dashboard kehadiran, grafik 7 hari, dan distribusi departemen
- CRUD karyawan, pencarian, filter, aktif/nonaktif
- Pendaftaran wajah dari kamera atau unggah foto (hingga 5 sampel)
- Kiosk absensi: deteksi wajah, absen masuk/pulang, anti absen ganda
- Deteksi keterlambatan berdasarkan jam kerja + toleransi
- Input absensi manual oleh admin
- Pengajuan izin/sakit/cuti dan persetujuan otomatis ke absensi
- Laporan bulanan (hadir, terlambat, izin, sakit, cuti, alpha, jam kerja, %)
- Ekspor CSV kompatibel Excel
- Pengaturan jam kerja, hari kerja, zona waktu, ambang wajah, ubah password
- Ekspor/impor backup JSON

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Web | HTML, CSS, JavaScript vanilla (tanpa build step) |
| Data | `localStorage` browser |
| Wajah | face-api.js (TinyFaceDetector + FaceLandmark68 + FaceRecognition) |
| Model | CDN jsDelivr (perlu internet saat pemuatan pertama) |

## Versi lain

- **PHP + MySQL** di folder `php/` — backend penuh dengan sesi, CSRF, PDO, dan
  pengenalan wajah OpenCV LBPH. Dokumentasi: [php/README.md](php/README.md).
- **Python legacy** di folder `app/` — FastAPI + SQLAlchemy + SQLite.
  Dokumentasi: [README-python.md](README-python.md).
