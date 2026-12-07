<div class="page-head">
  <div>
    <h1>Rekap Bulanan</h1>
    <p class="sub"><?= e(BULAN[(int) $report['month'] - 1]) ?> <?= (int) $report['year'] ?> · <?= (int) $report['workday_count'] ?> hari kerja</p>
  </div>
  <div class="page-actions">
    <form method="get" action="/reports" style="display:flex;gap:10px;align-items:center">
      <select class="select js-autosubmit" name="month" style="min-width:180px">
        <?php foreach ($month_options as $option): ?>
        <option value="<?= e($option['value']) ?>" <?= $option['value'] === $selected ? 'selected' : '' ?>><?= e($option['label']) ?></option>
        <?php endforeach; ?>
      </select>
      <noscript><button class="btn" type="submit">Terapkan</button></noscript>
    </form>
    <a class="btn btn-primary" href="/reports/export.csv?month=<?= e($selected) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
      Ekspor CSV
    </a>
  </div>
</div>

<div class="grid grid-4">
  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon indigo">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </div>
      <div class="stat-label">Karyawan Aktif</div>
    </div>
    <div class="stat-value"><?= count($report['rows']) ?> <small>orang</small></div>
  </div>
  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      </div>
      <div class="stat-label">Total Hadir</div>
    </div>
    <div class="stat-value"><?= (int) $report['totals']['present'] ?> <small>hari</small></div>
  </div>
  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon amber">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
      </div>
      <div class="stat-label">Total Terlambat</div>
    </div>
    <div class="stat-value"><?= (int) $report['totals']['late'] ?> <small>kali</small></div>
  </div>
  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon rose">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </div>
      <div class="stat-label">Total Alpha</div>
    </div>
    <div class="stat-value"><?= (int) $report['totals']['alpha'] ?> <small>hari</small></div>
  </div>
</div>

<div class="card mt-18">
  <div class="card-head">
    <div>
      <h3>Rekap per Karyawan</h3>
      <div class="sub">Periode <?= e(tanggal_singkat($report['first'])) ?> — <?= e(tanggal_singkat($report['last'])) ?></div>
    </div>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th class="right">Hadir</th>
          <th class="right">Terlambat</th>
          <th class="right">Izin</th>
          <th class="right">Sakit</th>
          <th class="right">Cuti</th>
          <th class="right">Alpha</th>
          <th class="right">Jam Kerja</th>
          <th style="min-width:150px">Kehadiran</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($report['rows'] as $row): ?>
        <?php $employee = $row['employee']; ?>
        <tr>
          <td>
            <div class="person">
              <div class="avatar avatar-sm">
                <span><?= e(initials($employee['full_name'])) ?></span>
                <?php if ($employee['face_label'] !== null): ?>
                <img src="/employees/<?= (int) $employee['id'] ?>/photo" alt="" onerror="this.remove()">
                <?php endif; ?>
              </div>
              <div>
                <div class="person-name"><?= e($employee['full_name']) ?></div>
                <div class="person-sub"><?= e($employee['employee_code']) ?> · <?= e($employee['department'] ?: '-') ?></div>
              </div>
            </div>
          </td>
          <td class="right tabular"><?= (int) $row['present'] ?></td>
          <td class="right tabular"><?= (int) $row['late'] ?></td>
          <td class="right tabular"><?= (int) $row['izin'] ?></td>
          <td class="right tabular"><?= (int) $row['sakit'] ?></td>
          <td class="right tabular"><?= (int) $row['cuti'] ?></td>
          <td class="right tabular" style="color:<?= $row['alpha'] ? '#dc2626' : 'inherit' ?>;font-weight:<?= $row['alpha'] ? '650' : '400' ?>"><?= (int) $row['alpha'] ?></td>
          <td class="right tabular"><?= e($row['hours']) ?> j</td>
          <td>
            <div class="flex items-center gap-10">
              <div class="progress" style="flex:1"><span style="width: <?= (int) $row['rate'] ?>%"></span></div>
              <strong style="font-size:12px;min-width:34px;text-align:right"><?= (int) $row['rate'] ?>%</strong>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if ($report['rows'] === []): ?>
        <tr>
          <td colspan="9"><div class="empty"><p>Belum ada karyawan aktif.</p></div></td>
        </tr>
        <?php endif; ?>
      </tbody>
      <?php if ($report['rows'] !== []): ?>
      <tfoot>
        <tr style="background:var(--surface-2);font-weight:650">
          <td>TOTAL</td>
          <td class="right tabular"><?= (int) $report['totals']['present'] ?></td>
          <td class="right tabular"><?= (int) $report['totals']['late'] ?></td>
          <td class="right tabular"><?= (int) $report['totals']['izin'] ?></td>
          <td class="right tabular"><?= (int) $report['totals']['sakit'] ?></td>
          <td class="right tabular"><?= (int) $report['totals']['cuti'] ?></td>
          <td class="right tabular"><?= (int) $report['totals']['alpha'] ?></td>
          <td class="right tabular"><?= e($report['totals']['hours']) ?> j</td>
          <td></td>
        </tr>
      </tfoot>
      <?php endif; ?>
    </table>
  </div>
</div>

<div class="hint-box mt-18">
  <strong>Catatan perhitungan:</strong> Alpha = hari kerja yang sudah berlalu pada bulan ini dikurangi kehadiran dan izin/sakit/cuti yang disetujui. Hari kerja mengikuti pengaturan (default Senin–Jumat). Jam kerja dihitung dari selisih absen masuk dan pulang.
</div>
