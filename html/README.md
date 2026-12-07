# FacePresence — Versi Pure HTML

Aplikasi absensi karyawan dengan pengenalan wajah yang berjalan **sepenuhnya di
browser**. Tidak ada PHP, tidak ada MySQL, dan tidak ada proses backend.
Semua data disimpan di `localStorage`, sedangkan pengenalan wajah diproses
lokal memakai [face-api.js](https://github.com/justadudewhohacks/face-api.js).

## Menjalankan

### Cara 1 — buka langsung

Ekstrak folder ini, lalu buka `index.html` dengan Chrome, Edge, atau Firefox.

### Cara 2 — server statis (disarankan untuk kamera)

Beberapa browser membatasi kamera pada `file://`. Jalankan server statis:

```bash
cd facepresence-html
python3 -m http.server 8000
```

Windows:

```bat
cd facepresence-html
python -m http.server 8000
```

Buka `http://localhost:8000`, lalu login **admin / admin123**.

## Fitur

- Dashboard kehadiran, grafik 7 hari, distribusi departemen
- CRUD karyawan, pencarian, filter, aktif/nonaktif
- Pendaftaran wajah dari kamera atau unggah foto (hingga 5 sampel)
- Kiosk absensi: deteksi wajah, absen masuk/pulang, anti absen ganda
- Deteksi keterlambatan dari jam kerja + toleransi
- Input absensi manual
- Pengajuan izin/sakit/cuti dan persetujuan otomatis
- Laporan bulanan dan ekspor CSV
- Pengaturan jam kerja, hari kerja, zona waktu, ambang wajah, ubah password
- Ekspor/impor backup JSON

## Alur singkat

1. Login `admin` / `admin123`.
2. Buka **Karyawan → Tambah Karyawan**.
3. Di halaman detail, aktifkan kamera lalu **Ambil Sampel**, atau **Unggah Foto**.
4. Buka **Kiosk Absensi**, izinkan kamera, dan hadapkan wajah.
5. Absen masuk/pulang tercatat otomatis.

Jika kamera tidak tersedia, kiosk menyediakan tombol **Unggah Foto**.

## Penyimpanan data

- Kunci `localStorage`: `facepresence.html.v1`
- Data hanya ada di browser/perangkat yang dipakai.
- Gunakan **Pengaturan → Ekspor Backup** untuk memindahkan data.
- Menghapus data situs di browser akan menghapus seluruh data aplikasi.
- Mode incognito/private tidak menyimpan data setelah tab ditutup.

## Pengenalan wajah

- Model diunduh dari CDN jsDelivr saat pertama kali dipakai:
  `face-api.js` + model TinyFaceDetector, FaceLandmark68, dan FaceRecognition.
- Diperlukan koneksi internet saat memuat model. Setelah di-cache browser,
  pemuatan berikutnya biasanya lebih cepat.
- Ambang default `0.50`. Nilai lebih kecil = lebih ketat.
- Hasil terbaik: pencahayaan cukup, wajah menghadap kamera, tanpa masker.

## Batasan keamanan

Ini adalah aplikasi demo/offline-first. Login dan data berjalan di sisi klien,
sehingga siapa pun yang menguasai browser dapat membaca atau mengubah data.
Untuk penggunaan produksi, gunakan versi backend (PHP/MySQL) dengan autentikasi
server, hak akses, dan database terpusat.

## Struktur

```
index.html
assets/
  css/app.css
  js/data.js        data demo, localStorage, helper tanggal
  js/face.js        pemuatan model, deteksi, kamera, jarak descriptor
  js/app.js         layout, login, dashboard, router
  js/employees.js   karyawan + pendaftaran wajah
  js/attendance.js  riwayat + absensi manual + CSV
  js/leave.js       izin/cuti
  js/reports.js     laporan bulanan + CSV
  js/settings.js    pengaturan + backup
  js/kiosk.js       kiosk + pengenalan wajah
```

## Troubleshooting

**`face-api.js belum termuat` / `Model wajah gagal dimuat`**
Periksa koneksi internet dan firewall. CDN yang dipakai:
`cdn.jsdelivr.net`. Aplikasi lain tetap bisa dipakai (absensi manual).

**Kamera tidak dapat diakses**
Buka lewat `http://localhost` (bukan `file://`), izinkan kamera di browser,
tutup aplikasi lain yang memakai kamera, lalu muat ulang. Gunakan **Unggah Foto**
sebagai alternatif.

**Wajah tidak terdeteksi saat pendaftaran**
Pastikan pratinjau kamera sudah menampilkan gambar (bukan kotak hitam), wajah
berada di dalam panduan, jarak sekitar 30–60 cm, dan cahaya datang dari depan.
Deteksi memakai mode cepat 320px; jika gagal, aplikasi mencoba mode robust 416px
satu kali. Jika kamera tetap tidak mendeteksi, gunakan **Unggah Foto** dengan foto
wajah yang terang dan menghadap kamera.

**Pengambilan sampel terasa lambat**
Aplikasi memakai kamera 640×480 dan menyimpan sampel 256px agar ringan. Sampel
pertama setelah model dimuat bisa lebih lama karena browser menyiapkan model;
sampel berikutnya biasanya jauh lebih cepat. Tutup tab/aplikasi lain yang memakai
kamera atau CPU berat.

**Data hilang**
Data tersimpan di localStorage. Jika browser dibersihkan, mode incognito
ditutup, atau origin berubah (`file://` vs `localhost`), data tidak terbaca.
Gunakan ekspor backup secara berkala.

**Tampilan berantakan setelah update**
Muat ulang dengan `Ctrl+F5` agar CSS/JS terbaru terpakai.
