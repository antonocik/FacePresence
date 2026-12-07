<?php
$maxPresent = max(array_column($data['series'], 'present')) ?: 1;
$maxDept = $data['departments'] !== [] ? max(array_column($data['departments'], 1)) : 1;
?>
<div class="page-head">
  <div>
    <h1>Ringkasan Kehadiran</h1>
    <p class="sub"><?= e(tanggal($data['today'])) ?> · pembaruan <?= e(jam($data['now'], true)) ?> WIB</p>
  </div>
  <div class="page-actions">
    <a class="btn" href="/attendance">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2h-4"/><rect x="9" y="1.5" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
      Riwayat
    </a>
    <a class="btn btn-primary" href="/employees/new">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      Tambah Karyawan
    </a>
  </div>
</div>

<div class="grid grid-4">
  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon indigo">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </div>
      <div class="stat-label">Total Karyawan Aktif</div>
    </div>
    <div class="stat-value"><?= (int) $data['total_employees'] ?> <small>orang</small></div>
    <div class="stat-foot"><strong><?= (int) $data['checked_in_now'] ?></strong> masih berada di kantor</div>
  </div>

  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      </div>
      <div class="stat-label">Hadir Hari Ini</div>
    </div>
    <div class="stat-value"><?= (int) $data['present'] ?> <small>orang</small></div>
    <div class="stat-foot">Tingkat kehadiran <strong><?= (int) $data['attendance_rate'] ?>%</strong></div>
  </div>

  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon amber">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
      </div>
      <div class="stat-label">Terlambat</div>
    </div>
    <div class="stat-value"><?= (int) $data['late'] ?> <small>orang</small></div>
    <div class="stat-foot">Toleransi <?= e($app_settings['late_tolerance'] ?? '10') ?> menit</div>
  </div>

  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon rose">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </div>
      <div class="stat-label">Belum Absen</div>
    </div>
    <div class="stat-value"><?= (int) $data['absent'] ?> <small>orang</small></div>
    <div class="stat-foot"><strong><?= (int) $data['on_leave'] ?></strong> sedang izin / cuti</div>
  </div>
</div>

<div class="grid grid-2-1 mt-18">
  <div class="card chart-card">
    <div class="card-head">
      <div>
        <h3>Kehadiran 7 Hari Terakhir</h3>
        <div class="sub">Jumlah karyawan yang tercatat hadir per hari</div>
      </div>
      <div class="spacer"></div>
      <div class="legend">
        <span><i style="background:#4f46e5"></i>Hadir</span>
        <span><i style="background:#f59e0b"></i>Terlambat</span>
      </div>
    </div>
    <div class="card-pad">
      <div class="bars">
        <?php foreach ($data['series'] as $item): ?>
        <div class="bar-col">
          <div class="bar-value"><?= (int) $item['present'] ?></div>
          <div class="bar-track">
            <?php if ($item['present'] > 0): ?>
            <div class="bar-stack" style="height: <?= round($item['present'] / $maxPresent * 100, 1) ?>%">
              <div class="seg-present" style="flex: <?= (int) ($item['present'] - $item['late']) ?>"></div>
              <?php if ($item['late'] > 0): ?><div class="seg-late" style="flex: <?= (int) $item['late'] ?>"></div><?php endif; ?>
            </div>
            <?php endif; ?>
          </div>
          <div class="bar-day"><?= e(HARI_SINGKAT[(int) date('N', strtotime($item['date'])) - 1]) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h3>Karyawan per Departemen</h3>
        <div class="sub">Distribusi karyawan aktif</div>
      </div>
    </div>
    <div class="card-pad">
      <?php if ($data['departments'] !== []): ?>
        <?php foreach ($data['departments'] as [$name, $count]): ?>
        <div class="dept-row">
          <div class="dept-meta"><strong><?= e($name) ?></strong><span><?= (int) $count ?> orang</span></div>
          <div class="progress"><span style="width: <?= (int) round($count / $maxDept * 100) ?>%"></span></div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty" style="padding:24px 0">
          <p>Belum ada data karyawan.</p>
        </div>
      <?php endif; ?>

      <div class="divider"></div>
      <div class="stat-line"><span>Tingkat kehadiran hari ini</span><strong><?= (int) $data['attendance_rate'] ?>%</strong></div>
      <div class="stat-line"><span>Izin / sakit / cuti</span><strong><?= (int) $data['on_leave'] ?> orang</strong></div>
      <div class="stat-line"><span>Masih di kantor</span><strong><?= (int) $data['checked_in_now'] ?> orang</strong></div>
      <a class="btn btn-primary btn-block mt-16" href="/kiosk" target="_blank" rel="noopener">Buka Kiosk Absensi</a>
    </div>
  </div>
</div>

<div class="card mt-18">
  <div class="card-head">
    <div>
      <h3>Aktivitas Absensi Terbaru</h3>
      <div class="sub">8 catatan terakhir</div>
    </div>
    <div class="spacer"></div>
    <a class="btn btn-sm" href="/attendance">Lihat semua</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Tanggal</th>
          <th>Masuk</th>
          <th>Pulang</th>
          <th>Status</th>
          <th>Metode</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($data['recent'] as $record): ?>
        <tr>
          <td>
            <div class="person">
              <div class="avatar avatar-sm">
                <img src="/employees/<?= (int) $record['employee_id'] ?>/photo" alt="" onerror="this.style.display='none'">
                <span style="position:absolute"><?= e(initials($record['full_name'])) ?></span>
              </div>
              <div>
                <div class="person-name"><?= e($record['full_name']) ?></div>
                <div class="person-sub"><?= e($record['employee_code']) ?> · <?= e($record['department'] ?: '-') ?></div>
              </div>
            </div>
          </td>
          <td class="nowrap"><?= e(tanggal_singkat($record['date'])) ?></td>
          <td class="tabular"><?= e(jam($record['check_in'])) ?></td>
          <td class="tabular"><?= e(jam($record['check_out'])) ?></td>
          <td><span class="badge badge-<?= e($record['status']) ?>"><?= e(status_label($record['status'])) ?></span></td>
          <td>
            <?php if ($record['method'] === 'face'): ?>
            <span class="badge badge-primary">Wajah</span>
            <?php elseif ($record['method'] === 'manual'): ?>
            <span class="badge badge-neutral">Manual</span>
            <?php else: ?>
            <span class="badge badge-neutral"><?= e(ucfirst($record['method'])) ?></span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if ($data['recent'] === []): ?>
        <tr>
          <td colspan="6">
            <div class="empty">
              <h4>Belum ada aktivitas absensi</h4>
              <p>Buka mode kiosk untuk mulai mencatat kehadiran dengan wajah.</p>
            </div>
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
