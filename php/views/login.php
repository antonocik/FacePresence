<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk · <?= e(APP_NAME) ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='24' fill='%234f46e5'/%3E%3Ctext x='50' y='70' font-size='54' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'%3EF%3C/text%3E%3C/svg%3E">
  <link rel="stylesheet" href="/static/css/app.css">
</head>
<body>
<div class="auth">
  <section class="auth-visual">
    <div class="auth-brand">
      <div class="brand-logo">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/>
          <circle cx="12" cy="10" r="2.6"/><path d="M7.5 17c.6-2.2 2.4-3.4 4.5-3.4s3.9 1.2 4.5 3.4"/>
        </svg>
      </div>
      <div>
        <div class="brand-name"><?= e(APP_NAME) ?></div>
        <div class="brand-sub">Face Attendance System</div>
      </div>
    </div>

    <div class="auth-hero">
      <h1>Absensi karyawan<br>cukup dengan wajah.</h1>
      <p>Sistem kehadiran modern berbasis pengenalan wajah. Cepat, akurat, dan tanpa kontak — cocok untuk kantor, pabrik, sekolah, maupun cabang dengan banyak karyawan.</p>
      <div class="auth-features">
        <div class="auth-feature">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
          <span>Pengenalan wajah real-time dengan OpenCV (LBPH)</span>
        </div>
        <div class="auth-feature">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
          <span>Absen masuk &amp; pulang otomatis, deteksi keterlambatan</span>
        </div>
        <div class="auth-feature">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
          <span>Rekap kehadiran, izin/cuti, dan ekspor laporan CSV</span>
        </div>
      </div>
    </div>

    <div class="auth-foot">© <?= e(APP_NAME) ?> — Sistem Absensi Wajah</div>
  </section>

  <section class="auth-panel">
    <div class="auth-card">
      <h2>Selamat datang kembali</h2>
      <p class="sub">Masuk ke panel administrator untuk mengelola absensi.</p>

      <?php foreach ($flashes as $item): ?>
      <div class="alert alert-<?= $item['category'] === 'danger' ? 'danger' : 'info' ?>"><?= e($item['message']) ?></div>
      <?php endforeach; ?>

      <form method="post" action="/login">
        <?= csrf_field() ?>
        <div class="field">
          <label for="username">Username</label>
          <input class="input" type="text" id="username" name="username" autocomplete="username" required autofocus placeholder="admin">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input class="input" type="password" id="password" name="password" autocomplete="current-password" required placeholder="••••••••">
        </div>
        <button class="btn btn-primary btn-block" type="submit" style="margin-top:8px">Masuk ke Dashboard</button>
      </form>

      <div class="auth-demo">
        Akun demo: <code>admin</code> / <code>admin123</code><br>
        Segera ubah password melalui menu <strong>Pengaturan</strong> setelah masuk.
      </div>
      <div class="auth-back"><a href="/kiosk">Buka mode Kiosk Absensi →</a></div>
    </div>
  </section>
</div>
<script src="/static/js/app.js"></script>
</body>
</html>
