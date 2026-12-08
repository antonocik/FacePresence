(function () {
  'use strict';

  const { util, data, face } = window.FP;
  const app = document.getElementById('app');
  const modalRoot = document.getElementById('modal-root');
  const toastRoot = document.getElementById('toasts');

  const ICONS = {
    dashboard: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    camera: '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3.4"/>',
    users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    clipboard: '<path d="M9 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2h-4"/><rect x="9" y="1.5" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/>',
    calendar: '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18M9 14h6"/>',
    chart: '<path d="M3 3v18h18"/><rect x="7" y="11" width="3" height="6" rx="1"/><rect x="12" y="7" width="3" height="10" rx="1"/><rect x="17" y="13" width="3" height="4" rx="1"/>',
    settings: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1 1.55V21a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1.11-1.55 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.7 1.7 0 0 0 .34-1.87 1.7 1.7 0 0 0-1.55-1H3a2 2 0 1 1 0-4h.09a1.7 1.7 0 0 0 1.55-1.11 1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.7 1.7 0 0 0 1.87.34h.09a1.7 1.7 0 0 0 1-1.55V3a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.7 1.7 0 0 0-.34 1.87v.09a1.7 1.7 0 0 0 1.55 1H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.51 1Z"/>',
    logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    back: '<path d="M19 12H5M12 19l-7-7 7-7"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
    download: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
    upload: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
    refresh: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
    volume: '<path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/>',
    check: '<path d="M20 6 9 17l-5-5"/>',
    x: '<path d="M18 6 6 18M6 6l12 12"/>',
    trash: '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6"/>',
    edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    user: '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
    database: '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v6c0 1.7 4 3 9 3s9-1.3 9-3V5M3 11v6c0 1.7 4 3 9 3s9-1.3 9-3v-6"/>',
    play: '<path d="m6 3 14 9-14 9V3Z"/>',
    menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
    arrowRight: '<path d="M5 12h14M13 6l6 6-6 6"/>',
  };

  function icon(name, size = 20) {
    return `<svg viewBox="0 0 24 24" width="${size}" height="${size}" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">${ICONS[name] || ''}</svg>`;
  }

  function esc(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function toast(message, type = 'info', timeout = 3800) {
    const element = document.createElement('div');
    element.className = `toast ${type}`;
    element.innerHTML = `<span>${esc(message)}</span><button type="button" aria-label="Tutup">&times;</button>`;
    toastRoot.appendChild(element);
    const remove = () => element.remove();
    element.querySelector('button').addEventListener('click', remove);
    setTimeout(remove, timeout);
  }

  function avatar(employee, size = 'sm') {
    const cls = size === 'lg' ? 'avatar avatar-lg' : size === 'md' ? 'avatar' : 'avatar avatar-sm';
    const photo = employee && employee.photo
      ? `<img src="${esc(employee.photo)}" alt="" onerror="this.remove()">`
      : '';
    return `<div class="${cls}">${photo}<span>${esc(util.initials(employee ? employee.name : '?'))}</span></div>`;
  }

  const STATUS = {
    hadir: ['Hadir', 'badge-hadir'],
    terlambat: ['Terlambat', 'badge-terlambat'],
    izin: ['Izin', 'badge-izin'],
    sakit: ['Sakit', 'badge-sakit'],
    cuti: ['Cuti', 'badge-cuti'],
    alpha: ['Alpha', 'badge-alpha'],
    pending: ['Menunggu', 'badge-pending'],
    approved: ['Disetujui', 'badge-approved'],
    rejected: ['Ditolak', 'badge-rejected'],
  };

  function statusBadge(status) {
    const [label, cls] = STATUS[status] || [status || '-', 'badge-neutral'];
    return `<span class="badge ${cls}">${esc(label)}</span>`;
  }

  function methodBadge(method) {
    if (method === 'face') return '<span class="badge badge-primary">Wajah</span>';
    if (method === 'manual') return '<span class="badge badge-neutral">Manual</span>';
    if (method === 'izin' || method === 'leave') return '<span class="badge badge-neutral">Izin</span>';
    return `<span class="badge badge-neutral">${esc(method || '-')}</span>`;
  }

  function navigate(hash) {
    if (location.hash === hash) render();
    else location.hash = hash;
  }

  function openModal(title, body, footer = '') {
    modalRoot.innerHTML = `
      <dialog class="modal" id="appModal">
        <div class="modal-head">
          <h3>${esc(title)}</h3>
          <button class="icon-btn" type="button" data-action="modal-close" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">${body}</div>
        ${footer ? `<div class="modal-foot">${footer}</div>` : ''}
      </dialog>`;
    const dialog = modalRoot.querySelector('dialog');
    dialog.showModal();
    dialog.addEventListener('close', () => { modalRoot.innerHTML = ''; });
    return dialog;
  }

  function closeModal() {
    const dialog = document.getElementById('appModal');
    if (dialog) dialog.close();
  }

  function downloadFile(filename, content, type = 'text/csv;charset=utf-8') {
    const blob = new Blob([content], { type });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 1200);
  }

  function csv(rows) {
    return '\uFEFF' + rows
      .map((row) => row.map((cell) => `"${String(cell === null || cell === undefined ? '' : cell).replace(/"/g, '""')}"`).join(';'))
      .join('\r\n');
  }

  function navItem(href, key, label, iconName) {
    const active = uiState.activeNav === key ? 'active' : '';
    return `<a class="nav-item ${active}" href="${href}">${icon(iconName)}${label}</a>`;
  }

  const uiState = { activeNav: '', clockTimer: null };

  function layout(title, active, content) {
    uiState.activeNav = active;
    const settings = data.state.settings;
    const admin = data.state.admin;
    return `
      <div class="layout">
        <aside class="sidebar" id="sidebar">
          <div class="brand">
            <div class="brand-logo">${icon('camera', 22)}</div>
            <div>
              <div class="brand-name">FacePresence</div>
              <div class="brand-sub">Face Attendance</div>
            </div>
          </div>

          <div class="nav-group-label">Menu Utama</div>
          ${navItem('#/dashboard', 'dashboard', 'Dashboard', 'dashboard')}
          ${navItem('#/kiosk', 'kiosk', 'Kiosk Absensi', 'camera')}

          <div class="nav-group-label">Manajemen</div>
          ${navItem('#/employees', 'employees', 'Karyawan', 'users')}
          ${navItem('#/attendance', 'attendance', 'Riwayat Absensi', 'clipboard')}
          ${navItem('#/leave', 'leave', 'Izin &amp; Cuti', 'calendar')}
          ${navItem('#/reports', 'reports', 'Laporan', 'chart')}

          <div class="nav-group-label">Sistem</div>
          ${navItem('#/settings', 'settings', 'Pengaturan', 'settings')}

          <div class="sidebar-footer">
            <div class="user-chip">
              <div class="avatar">${esc(util.initials(admin.name))}</div>
              <div>
                <div class="user-chip-name">${esc(admin.name)}</div>
                <div class="user-chip-role">Administrator</div>
              </div>
            </div>
            <button class="btn btn-ghost btn-block" type="button" data-action="logout" style="justify-content:flex-start;color:#a5b4fc">
              ${icon('logout')} Keluar
            </button>
          </div>
        </aside>
        <div class="sidebar-overlay" id="sidebarOverlay" data-action="menu"></div>

        <div class="main">
          <header class="topbar">
            <button class="menu-toggle" type="button" data-action="menu" aria-label="Buka menu">${icon('menu', 20)}</button>
            <div class="topbar-title">${esc(title)}<span>${esc(settings.company_name)}</span></div>
            <div class="topbar-right">
              <div class="topbar-clock" id="topbarClock">--:--:--</div>
              <a class="btn btn-sm btn-primary" href="#/kiosk" target="_blank" rel="noopener">${icon('camera', 16)} Buka Kiosk</a>
            </div>
          </header>
          <main class="content">${content}</main>
        </div>
      </div>`;
  }

  function startClock() {
    clearInterval(uiState.clockTimer);
    const tick = () => {
      const element = document.getElementById('topbarClock');
      if (!element) return;
      try {
        element.textContent = new Intl.DateTimeFormat('id-ID', {
          timeZone: data.state.settings.timezone,
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit',
          hour12: false,
        }).format(new Date());
      } catch (error) {
        element.textContent = new Date().toLocaleTimeString('id-ID', { hour12: false });
      }
    };
    tick();
    uiState.clockTimer = setInterval(tick, 1000);
  }

  function stopAllMedia() {
    clearInterval(uiState.clockTimer);
    document.querySelectorAll('video').forEach((video) => face.stopCamera(video));
    if (typeof window.FP.ui.kioskCleanup === 'function') {
      try { window.FP.ui.kioskCleanup(); } catch (error) { console.warn(error); }
      window.FP.ui.kioskCleanup = null;
    }
  }

  let loginError = '';

  function loginView() {
    const error = loginError;
    loginError = '';
    return `
      <div class="auth">
        <section class="auth-visual">
          <div class="auth-brand">
            <div class="brand-logo">${icon('camera', 22)}</div>
            <div>
              <div class="brand-name">FacePresence</div>
              <div class="brand-sub">Face Attendance System</div>
            </div>
          </div>
          <div class="auth-hero">
            <h1>Absensi karyawan<br>cukup dengan wajah.</h1>
            <p>Sistem kehadiran modern berbasis pengenalan wajah. Cepat, akurat, dan tanpa kontak — cocok untuk kantor, pabrik, sekolah, maupun cabang dengan banyak karyawan.</p>
            <div class="auth-features">
              <div class="auth-feature">${icon('check', 20)}<span>Pengenalan wajah real-time di browser (face-api.js)</span></div>
              <div class="auth-feature">${icon('check', 20)}<span>Absen masuk &amp; pulang otomatis, deteksi keterlambatan</span></div>
              <div class="auth-feature">${icon('check', 20)}<span>Rekap kehadiran, izin/cuti, dan ekspor laporan CSV</span></div>
            </div>
          </div>
          <div class="auth-foot">© FacePresence — Sistem Absensi Wajah</div>
        </section>

        <section class="auth-panel">
          <div class="auth-card">
            <h2>Selamat datang kembali</h2>
            <p class="sub">Masuk ke panel administrator untuk mengelola absensi.</p>
            ${error ? `<div class="alert alert-danger">${esc(error)}</div>` : ''}
            <form data-form="login">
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
              ${data.storageMode === 'mysql'
                ? 'Data tersimpan di server MySQL. Segera ubah password melalui menu <strong>Pengaturan</strong>.'
                : 'Data tersimpan lokal di browser ini. Segera ubah password melalui menu <strong>Pengaturan</strong>.'}
            </div>
            <div class="auth-back">
              <a href="#/kiosk">Buka mode Kiosk Absensi →</a>
              <span class="muted">·</span>
              <a href="downloads/">Unduh paket source</a>
            </div>
          </div>
        </section>
      </div>`;
  }

  function dashboardContent() {
    const settings = data.state.settings;
    const employees = data.state.employees.filter((employee) => employee.active);
    const today = util.todayISO();
    const records = data.state.attendances.filter((record) => record.date === today);
    const presentRecords = records.filter((record) => record.checkIn && ['hadir', 'terlambat'].includes(record.status));
    const presentIds = new Set(presentRecords.map((record) => record.employeeId));
    const late = records.filter((record) => record.status === 'terlambat').length;
    const onLeave = records.filter((record) => ['izin', 'sakit', 'cuti'].includes(record.status)).length;
    const checkedInNow = records.filter((record) => record.checkIn && !record.checkOut && ['hadir', 'terlambat'].includes(record.status)).length;
    const absent = Math.max(0, employees.length - presentIds.size - onLeave);
    const rate = employees.length ? Math.round((presentIds.size / employees.length) * 100) : 0;

    const series = [];
    for (let offset = 6; offset >= 0; offset -= 1) {
      const date = util.addDays(today, -offset);
      const dayRecords = data.state.attendances.filter((record) => record.date === date && ['hadir', 'terlambat'].includes(record.status));
      series.push({
        date,
        present: dayRecords.length,
        late: dayRecords.filter((record) => record.status === 'terlambat').length,
      });
    }
    const maxPresent = Math.max(1, ...series.map((item) => item.present));

    const departmentMap = new Map();
    employees.forEach((employee) => {
      const name = employee.department || 'Tanpa departemen';
      departmentMap.set(name, (departmentMap.get(name) || 0) + 1);
    });
    const departments = [...departmentMap.entries()].sort((a, b) => b[1] - a[1]);
    const maxDept = Math.max(1, ...departments.map(([, count]) => count));

    const recent = [...data.state.attendances]
      .sort((a, b) => (b.date + (b.checkIn || '')).localeCompare(a.date + (a.checkIn || '')))
      .slice(0, 8);

    const bars = series.map((item) => {
      const height = item.present ? Math.round((item.present / maxPresent) * 100) : 0;
      const lateFlex = item.late;
      const presentFlex = Math.max(0, item.present - item.late);
      return `
        <div class="bar-col">
          <div class="bar-value">${item.present}</div>
          <div class="bar-track">
            ${item.present ? `<div class="bar-stack" style="height:${height}%">
              <div class="seg-present" style="flex:${presentFlex}"></div>
              ${lateFlex ? `<div class="seg-late" style="flex:${lateFlex}"></div>` : ''}
            </div>` : ''}
          </div>
          <div class="bar-day">${util.DAY_SHORT[util.weekdayIndex(item.date)]}</div>
        </div>`;
    }).join('');

    const deptRows = departments.length
      ? departments.map(([name, count]) => `
          <div class="dept-row">
            <div class="dept-meta"><strong>${esc(name)}</strong><span>${count} orang</span></div>
            <div class="progress"><span style="width:${Math.round((count / maxDept) * 100)}%"></span></div>
          </div>`).join('')
      : '<div class="empty" style="padding:24px 0"><p>Belum ada data karyawan.</p></div>';

    const recentRows = recent.length
      ? recent.map((record) => {
          const employee = data.employeeById(record.employeeId) || { name: 'Karyawan dihapus', code: '-', department: '' };
          return `
            <tr>
              <td>
                <div class="person">
                  ${avatar(employee, 'sm')}
                  <div>
                    <div class="person-name">${esc(employee.name)}</div>
                    <div class="person-sub">${esc(employee.code)} · ${esc(employee.department || '-')}</div>
                  </div>
                </div>
              </td>
              <td class="nowrap">${util.fmtDate(record.date, true)}</td>
              <td class="tabular">${esc(record.checkIn || '-')}</td>
              <td class="tabular">${esc(record.checkOut || '-')}</td>
              <td>${statusBadge(record.status)}</td>
              <td>${methodBadge(record.method)}</td>
            </tr>`;
        }).join('')
      : `<tr><td colspan="6"><div class="empty"><h4>Belum ada aktivitas absensi</h4><p>Buka mode kiosk untuk mulai mencatat kehadiran dengan wajah.</p></div></td></tr>`;

    return `
      <div class="page-head">
        <div>
          <h1>Ringkasan Kehadiran</h1>
          <p class="sub">${util.fmtDateLong(today)} · pembaruan ${util.nowHM()} WIB</p>
        </div>
        <div class="page-actions">
          <a class="btn" href="#/attendance">${icon('clipboard', 18)} Riwayat</a>
          <a class="btn btn-primary" href="#/employees/new">${icon('plus', 18)} Tambah Karyawan</a>
        </div>
      </div>

      <div class="grid grid-4">
        <div class="card stat-card">
          <div class="stat-top"><div class="stat-icon indigo">${icon('users')}</div><div class="stat-label">Total Karyawan Aktif</div></div>
          <div class="stat-value">${employees.length} <small>orang</small></div>
          <div class="stat-foot"><strong>${checkedInNow}</strong> masih berada di kantor</div>
        </div>
        <div class="card stat-card">
          <div class="stat-top"><div class="stat-icon green">${icon('check')}</div><div class="stat-label">Hadir Hari Ini</div></div>
          <div class="stat-value">${presentIds.size} <small>orang</small></div>
          <div class="stat-foot">Tingkat kehadiran <strong>${rate}%</strong></div>
        </div>
        <div class="card stat-card">
          <div class="stat-top"><div class="stat-icon amber">${icon('clock')}</div><div class="stat-label">Terlambat</div></div>
          <div class="stat-value">${late} <small>orang</small></div>
          <div class="stat-foot">Toleransi ${esc(settings.late_tolerance)} menit</div>
        </div>
        <div class="card stat-card">
          <div class="stat-top"><div class="stat-icon rose">${icon('x')}</div><div class="stat-label">Belum Absen</div></div>
          <div class="stat-value">${absent} <small>orang</small></div>
          <div class="stat-foot"><strong>${onLeave}</strong> sedang izin / cuti</div>
        </div>
      </div>

      <div class="grid grid-2-1 mt-18">
        <div class="card chart-card">
          <div class="card-head">
            <div><h3>Kehadiran 7 Hari Terakhir</h3><div class="sub">Jumlah karyawan yang tercatat hadir per hari</div></div>
            <div class="spacer"></div>
            <div class="legend"><span><i style="background:#4f46e5"></i>Hadir</span><span><i style="background:#f59e0b"></i>Terlambat</span></div>
          </div>
          <div class="card-pad"><div class="bars">${bars}</div></div>
        </div>

        <div class="card">
          <div class="card-head"><div><h3>Karyawan per Departemen</h3><div class="sub">Distribusi karyawan aktif</div></div></div>
          <div class="card-pad">
            ${deptRows}
            <div class="divider"></div>
            <div class="stat-line"><span>Tingkat kehadiran hari ini</span><strong>${rate}%</strong></div>
            <div class="stat-line"><span>Izin / sakit / cuti</span><strong>${onLeave} orang</strong></div>
            <div class="stat-line"><span>Masih di kantor</span><strong>${checkedInNow} orang</strong></div>
            <a class="btn btn-primary btn-block mt-16" href="#/kiosk">Buka Kiosk Absensi</a>
          </div>
        </div>
      </div>

      <div class="card mt-18">
        <div class="card-head">
          <div><h3>Aktivitas Absensi Terbaru</h3><div class="sub">8 catatan terakhir</div></div>
          <div class="spacer"></div>
          <a class="btn btn-sm" href="#/attendance">Lihat semua</a>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Karyawan</th><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Metode</th></tr></thead>
            <tbody>${recentRows}</tbody>
          </table>
        </div>
      </div>`;
  }

  function errorView(title, message) {
    return layout(title, '', `
      <div class="empty" style="padding:70px 20px">
        <h4>${esc(title)}</h4>
        <p>${esc(message)}</p>
        <a class="btn btn-primary mt-16" href="#/dashboard">Kembali ke Dashboard</a>
      </div>`);
  }

  function parseRoute() {
    const raw = location.hash.replace(/^#\/?/, '');
    const [pathPart, queryPart] = raw.split('?');
    const parts = pathPart.split('/').filter(Boolean);
    return { parts, query: new URLSearchParams(queryPart || ''), path: '/' + parts.join('/') };
  }

  function render() {
    stopAllMedia();
    const route = parseRoute();
    const logged = data.isAuthenticated();
    const head = route.parts[0] || '';

    if (head === 'kiosk') {
      document.body.classList.add('kiosk-body');
      app.innerHTML = window.FP.views.kiosk ? window.FP.views.kiosk(route) : errorView('Kiosk tidak tersedia', 'Modul kiosk belum dimuat.');
      startClock();
      if (window.FP.init && window.FP.init.kiosk) window.FP.init.kiosk(route);
      return;
    }

    document.body.classList.remove('kiosk-body');

    if (!logged) {
      app.innerHTML = loginView();
      return;
    }

    if (head === 'login' || head === '') {
      if (location.hash !== '#/dashboard') {
        location.hash = '#/dashboard';
        return;
      }
    }

    let viewName = head || 'dashboard';
    if (viewName === 'dashboard') {
      app.innerHTML = layout('Dashboard', 'dashboard', dashboardContent());
    } else if (viewName === 'employees') {
      app.innerHTML = window.FP.views.employees(route);
    } else if (viewName === 'attendance') {
      app.innerHTML = window.FP.views.attendance(route);
    } else if (viewName === 'leave') {
      app.innerHTML = window.FP.views.leave(route);
    } else if (viewName === 'reports') {
      app.innerHTML = window.FP.views.reports(route);
    } else if (viewName === 'settings') {
      app.innerHTML = window.FP.views.settings(route);
    } else {
      app.innerHTML = errorView('Halaman tidak ditemukan', 'Alamat yang Anda buka tidak tersedia.');
      return;
    }

    startClock();
    if (window.FP.init && window.FP.init[viewName]) window.FP.init[viewName](route);
  }

  window.FP.ui = {
    app,
    modalRoot,
    toastRoot,
    state: () => data.state,
    icon,
    esc,
    toast,
    avatar,
    statusBadge,
    methodBadge,
    navigate,
    openModal,
    closeModal,
    downloadFile,
    csv,
    layout,
    startClock,
    stopAllMedia,
    loginView,
    parseRoute,
    render,
  };
  window.FP.views = window.FP.views || {};
  window.FP.init = window.FP.init || {};
  window.FP.handlers = window.FP.handlers || {};
  window.FP.actions = window.FP.actions || {};
  window.FP.views.dashboard = () => layout('Dashboard', 'dashboard', dashboardContent());
  window.FP.views.login = loginView;

  app.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-form]');
    if (!form) return;
    event.preventDefault();
    const type = form.dataset.form;

    if (type === 'login') {
      const formData = new FormData(form);
      const username = String(formData.get('username') || '').trim();
      const password = String(formData.get('password') || '');
      try {
        const ok = await data.login(username, password);
        if (!ok) {
          loginError = 'Username atau password salah. Gunakan admin / admin123.';
          render();
          return;
        }
        toast('Selamat datang, ' + data.state.admin.name, 'success');
        if (location.hash === '#/dashboard') render();
        else location.hash = '#/dashboard';
      } catch (error) {
        loginError = error.message || 'Gagal login ke server MySQL.';
        render();
      }
      return;
    }

    const handler = window.FP.handlers[type];
    if (!handler) return;
    try {
      await handler(form, event);
    } catch (error) {
      console.error(error);
      toast(error.message || 'Terjadi kesalahan.', 'danger');
    }
  });

  function handleAction(element) {
    const action = element.dataset.action;
    if (action === 'logout') {
      data.logout().finally(() => {
        location.hash = '#/login';
        render();
      });
      return;
    }
    if (action === 'menu') {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('sidebarOverlay');
      if (sidebar) sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('show');
      return;
    }
    if (action === 'modal-close') {
      closeModal();
      return;
    }
    const handler = window.FP.actions[action];
    if (handler) {
      Promise.resolve(handler(element)).catch((error) => {
        console.error(error);
        toast(error.message || 'Terjadi kesalahan.', 'danger');
      });
    }
  }

  app.addEventListener('click', (event) => {
    const element = event.target.closest('[data-action]');
    if (element) handleAction(element);
  });

  modalRoot.addEventListener('click', (event) => {
    const element = event.target.closest('[data-action]');
    if (element) handleAction(element);
  });

  modalRoot.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-form]');
    if (!form) return;
    event.preventDefault();
    const handler = window.FP.handlers[form.dataset.form];
    if (!handler) return;
    try {
      await handler(form, event);
    } catch (error) {
      console.error(error);
      toast(error.message || 'Terjadi kesalahan.', 'danger');
    }
  });

  window.addEventListener('hashchange', render);
  window.addEventListener('error', (event) => {
    console.error(event.error || event.message);
  });
  window.addEventListener('unhandledrejection', (event) => {
    console.error(event.reason);
  });

  async function boot() {
    try {
      await data.init();
    } catch (error) {
      console.error('Gagal menyiapkan data FacePresence.', error);
    }
    render();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
