<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= (int) $code ?> · <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="/static/css/app.css">
</head>
<body>
<div class="auth" style="grid-template-columns:1fr">
  <section class="auth-panel" style="min-height:100vh">
    <div class="auth-card" style="text-align:center">
      <div style="font-size:64px;font-weight:800;color:#4f46e5;line-height:1"><?= (int) $code ?></div>
      <h2 style="margin-top:8px"><?= $code === 404 ? 'Halaman tidak ditemukan' : 'Terjadi kesalahan' ?></h2>
      <p class="sub"><?= e($message) ?></p>
      <div style="display:flex;gap:8px;justify-content:center;margin-top:18px">
        <a class="btn" href="/">Kembali ke Dashboard</a>
        <a class="btn btn-primary" href="/kiosk">Buka Kiosk</a>
      </div>
    </div>
  </section>
</div>
</body>
</html>
