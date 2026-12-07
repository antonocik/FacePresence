<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kiosk Absensi · <?= e(APP_NAME) ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='24' fill='%234f46e5'/%3E%3Ctext x='50' y='70' font-size='54' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'%3EF%3C/text%3E%3C/svg%3E">
  <link rel="stylesheet" href="/static/css/app.css">
</head>
<body class="kiosk-body">
<div class="kiosk">
  <header class="kiosk-header">
    <div class="kiosk-brand">
      <div class="brand-logo">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/>
          <circle cx="12" cy="10" r="2.6"/><path d="M7.5 17c.6-2.2 2.4-3.4 4.5-3.4s3.9 1.2 4.5 3.4"/>
        </svg>
      </div>
      <div>
        <div class="brand-name"><?= e($app_settings['company_name']) ?></div>
        <div class="brand-sub"><?= e(APP_NAME) ?> · Kiosk Absensi</div>
      </div>
    </div>

    <div class="kiosk-stats">
      <div class="kiosk-stat"><b id="statPresent"><?= (int) $present_today ?></b><span>Hadir</span></div>
      <div class="kiosk-stat"><b id="statTotal"><?= (int) $total_active ?></b><span>Karyawan</span></div>
    </div>

    <div class="kiosk-clock">
      <div class="time" id="kioskTime" data-timezone="<?= e($app_settings['timezone']) ?>">--:--:--</div>
      <div class="date" id="kioskDate">&nbsp;</div>
    </div>
  </header>

  <main class="kiosk-main">
    <div class="kiosk-stage">
      <video id="kioskVideo" autoplay playsinline muted></video>
      <div class="camera-overlay"><div class="face-guide"></div></div>
      <div class="scan-line"></div>
      <div class="kiosk-cam-state" id="camState">
        <span class="dot"></span><span id="camStateText">Mengaktifkan kamera...</span>
      </div>
    </div>

    <div class="kiosk-side">
      <div class="kiosk-panel" id="kioskPanel">
        <div id="idleState">
          <div class="kiosk-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/>
              <circle cx="12" cy="10" r="2.6"/><path d="M7.5 17c.6-2.2 2.4-3.4 4.5-3.4s3.9 1.2 4.5 3.4"/>
            </svg>
          </div>
          <h2><?= e($kiosk_message) ?></h2>
          <p>Absensi masuk &amp; pulang tercatat otomatis. Pastikan wajah terlihat jelas, pencahayaan cukup, dan hanya satu orang di depan kamera.</p>
        </div>

        <div class="kiosk-result" id="resultState">
          <div class="result-person">
            <div class="avatar">
              <span id="rInitials">--</span>
              <img id="rPhoto" alt="" onerror="this.style.display='none'">
            </div>
            <div>
              <div class="result-name" id="rName">-</div>
              <div class="result-role" id="rRole">-</div>
            </div>
          </div>
          <div class="result-grid">
            <div class="result-item"><span>Status</span><strong id="rStatus">-</strong></div>
            <div class="result-item"><span>Jam</span><strong id="rTime">-</strong></div>
            <div class="result-item"><span>Masuk</span><strong id="rIn">-</strong></div>
            <div class="result-item"><span>Pulang</span><strong id="rOut">-</strong></div>
          </div>
          <div class="result-note" id="rNote">-</div>
        </div>
      </div>
    </div>
  </main>

  <footer class="kiosk-footer">
    <span>Pengenalan wajah diproses lokal di server (OpenCV LBPH).</span>
    <div class="spacer"></div>
    <button class="kiosk-btn" id="soundBtn" type="button">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/></svg>
      <span id="soundLabel">Suara Aktif</span>
    </button>
    <button class="kiosk-btn" id="restartBtn" type="button">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
      Mulai Ulang Kamera
    </button>
    <a class="kiosk-btn" href="/">Panel Admin</a>
  </footer>
</div>
<script src="/static/js/app.js"></script>
<script src="/static/js/kiosk.js"></script>
</body>
</html>
