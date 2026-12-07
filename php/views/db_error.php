<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Database belum siap · FacePresence</title>
  <link rel="stylesheet" href="/static/css/app.css">
</head>
<body>
<div class="auth" style="grid-template-columns:1fr">
  <section class="auth-panel" style="min-height:100vh">
    <div class="auth-card" style="max-width:640px">
      <h2>Database belum siap</h2>
      <p class="sub">Aplikasi tidak dapat terhubung ke MySQL/MariaDB. Ikuti langkah berikut.</p>

      <div class="alert alert-danger" style="word-break:break-word">
        <?= e($errorMessage ?? 'Koneksi database gagal.') ?>
      </div>

      <ol style="line-height:1.9;padding-left:20px;font-size:14px">
        <li>Pastikan server <strong>MySQL/MariaDB sudah berjalan</strong> (di XAMPP: klik <em>Start</em> pada MySQL).</li>
        <li>Buka terminal di folder <code>php</code>, lalu jalankan:<br>
          <code>php bin/setup.php</code><br>
          Jika user root MySQL memakai password:<br>
          <code>php bin/setup.php --root-pass=PASSWORD_ANDA</code>
        </li>
        <li>Alternatif manual: impor <code>database/setup.sql</code> lalu
          <code>database/schema.sql</code> melalui phpMyAdmin.</li>
        <li>Periksa file <code>.env</code>: nilai <code>DB_HOST</code>,
          <code>DB_PORT</code>, <code>DB_NAME</code>, <code>DB_USER</code>, dan
          <code>DB_PASS</code> harus sama dengan user MySQL yang dibuat.</li>
      </ol>

      <div class="hint-box" style="margin-top:16px">
        Error <strong>1045 Access denied</strong> berarti user/password MySQL tidak cocok.
        Jalankan <code>php bin/setup.php</code> untuk membuat ulang user
        <code>facepresence</code> beserta passwordnya.
      </div>

      <div style="display:flex;gap:8px;margin-top:18px">
        <a class="btn btn-primary" href="/">Coba lagi</a>
        <a class="btn" href="/health">Health check</a>
      </div>
    </div>
  </section>
</div>
</body>
</html>
