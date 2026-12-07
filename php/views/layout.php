<?php /** @var string $content */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='24' fill='%234f46e5'/%3E%3Ctext x='50' y='70' font-size='54' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'%3EF%3C/text%3E%3C/svg%3E">
  <link rel="stylesheet" href="/static/css/app.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div class="brand-logo">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/>
          <circle cx="12" cy="10" r="2.6"/><path d="M7.5 17c.6-2.2 2.4-3.4 4.5-3.4s3.9 1.2 4.5 3.4"/>
        </svg>
      </div>
      <div>
        <div class="brand-name"><?= e(APP_NAME) ?></div>
        <div class="brand-sub">Face Attendance</div>
      </div>
    </div>

    <div class="nav-group-label">Menu Utama</div>
    <a class="nav-item <?= $path === '/' ? 'active' : '' ?>" href="/">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
      Dashboard
    </a>
    <a class="nav-item <?= str_starts_with($path, '/kiosk') ? 'active' : '' ?>" href="/kiosk" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3.4"/></svg>
      Kiosk Absensi
    </a>

    <div class="nav-group-label">Manajemen</div>
    <a class="nav-item <?= str_starts_with($path, '/employees') ? 'active' : '' ?>" href="/employees">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Karyawan
    </a>
    <a class="nav-item <?= str_starts_with($path, '/attendance') ? 'active' : '' ?>" href="/attendance">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2h-4"/><rect x="9" y="1.5" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
      Riwayat Absensi
    </a>
    <a class="nav-item <?= str_starts_with($path, '/leave') ? 'active' : '' ?>" href="/leave">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18M9 14h6"/></svg>
      Izin &amp; Cuti
    </a>
    <a class="nav-item <?= str_starts_with($path, '/reports') ? 'active' : '' ?>" href="/reports">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><rect x="7" y="11" width="3" height="6" rx="1"/><rect x="12" y="7" width="3" height="10" rx="1"/><rect x="17" y="13" width="3" height="4" rx="1"/></svg>
      Laporan
    </a>

    <div class="nav-group-label">Sistem</div>
    <a class="nav-item <?= str_starts_with($path, '/settings') ? 'active' : '' ?>" href="/settings">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1 1.55V21a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1.11-1.55 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.7 1.7 0 0 0 .34-1.87 1.7 1.7 0 0 0-1.55-1H3a2 2 0 1 1 0-4h.09a1.7 1.7 0 0 0 1.55-1.11 1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.7 1.7 0 0 0 1.87.34h.09a1.7 1.7 0 0 0 1-1.55V3a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.7 1.7 0 0 0-.34 1.87v.09a1.7 1.7 0 0 0 1.55 1H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.51 1Z"/></svg>
      Pengaturan
    </a>

    <div class="sidebar-footer">
      <div class="user-chip">
        <div class="avatar"><?= e($admin ? initials($admin['name']) : 'A') ?></div>
        <div>
          <div class="user-chip-name"><?= e($admin['name'] ?? 'Administrator') ?></div>
          <div class="user-chip-role">Administrator</div>
        </div>
      </div>
      <form method="post" action="/logout">
        <?= csrf_field() ?>
        <button class="btn btn-ghost btn-block" type="submit" style="justify-content:flex-start;color:#a5b4fc">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
          Keluar
        </button>
      </form>
    </div>
  </aside>
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <div class="main">
    <header class="topbar">
      <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
      <div class="topbar-title">
        <?= e($pageTitle) ?>
        <span><?= e($app_settings['company_name'] ?? '') ?></span>
      </div>
      <div class="topbar-right">
        <div class="topbar-clock" id="topbarClock" data-timezone="<?= e($app_settings['timezone'] ?? 'Asia/Jakarta') ?>">--:--:--</div>
        <a class="btn btn-sm btn-primary" href="/kiosk" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3.2"/></svg>
          Buka Kiosk
        </a>
      </div>
    </header>

    <main class="content">
      <?= $content ?>
    </main>
  </div>
</div>

<div class="toasts" id="toasts">
  <?php foreach ($flashes as $item): ?>
  <div class="toast <?= e($item['category']) ?>">
    <span><?= e($item['message']) ?></span>
    <button type="button" aria-label="Tutup">&times;</button>
  </div>
  <?php endforeach; ?>
</div>

<script src="/static/js/app.js"></script>
</body>
</html>
