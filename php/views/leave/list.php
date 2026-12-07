<?php
$statusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
$activeStyle = 'border-color:#4f46e5;color:#4338ca';
?>
<div class="page-head">
  <div>
    <h1>Izin, Sakit &amp; Cuti</h1>
    <p class="sub">Kelola pengajuan ketidakhadiran karyawan</p>
  </div>
  <div class="page-actions">
    <button class="btn btn-primary" type="button" data-dialog-open="leaveDialog">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      Ajukan Izin
    </button>
  </div>
</div>

<div class="grid grid-3" style="margin-bottom:18px">
  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon amber">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
      </div>
      <div class="stat-label">Menunggu Persetujuan</div>
    </div>
    <div class="stat-value"><?= (int) $summary['pending'] ?> <small>pengajuan</small></div>
  </div>
  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      </div>
      <div class="stat-label">Disetujui</div>
    </div>
    <div class="stat-value"><?= (int) $summary['approved'] ?> <small>pengajuan</small></div>
  </div>
  <div class="card stat-card">
    <div class="stat-top">
      <div class="stat-icon rose">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </div>
      <div class="stat-label">Ditolak</div>
    </div>
    <div class="stat-value"><?= (int) $summary['rejected'] ?> <small>pengajuan</small></div>
  </div>
</div>

<div class="chip-row" style="margin-bottom:14px">
  <a class="chip" href="/leave" style="<?= $status === '' ? $activeStyle : '' ?>">Semua</a>
  <a class="chip" href="/leave?status=pending" style="<?= $status === 'pending' ? $activeStyle : '' ?>">Menunggu</a>
  <a class="chip" href="/leave?status=approved" style="<?= $status === 'approved' ? $activeStyle : '' ?>">Disetujui</a>
  <a class="chip" href="/leave?status=rejected" style="<?= $status === 'rejected' ? $activeStyle : '' ?>">Ditolak</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Jenis</th>
          <th>Periode</th>
          <th>Durasi</th>
          <th>Alasan</th>
          <th>Status</th>
          <th class="right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($requests as $item): ?>
        <?php $days = max(1, (int) ((strtotime((string) $item['end_date']) - strtotime((string) $item['start_date'])) / 86400) + 1); ?>
        <tr>
          <td>
            <div class="person">
              <div class="avatar avatar-sm">
                <span><?= e(initials($item['full_name'])) ?></span>
                <?php if ($item['face_label'] !== null): ?>
                <img src="/employees/<?= (int) $item['employee_id'] ?>/photo" alt="" onerror="this.remove()">
                <?php endif; ?>
              </div>
              <div>
                <div class="person-name"><?= e($item['full_name']) ?></div>
                <div class="person-sub"><?= e($item['employee_code']) ?></div>
              </div>
            </div>
          </td>
          <td><span class="badge badge-<?= e($item['leave_type']) ?>"><?= e(status_label($item['leave_type'])) ?></span></td>
          <td class="nowrap">
            <div><?= e(tanggal_singkat($item['start_date'])) ?></div>
            <div class="sub">s/d <?= e(tanggal_singkat($item['end_date'])) ?></div>
          </td>
          <td class="tabular"><?= $days ?> hari</td>
          <td class="muted" style="max-width:260px"><?= e($item['reason'] ?: '-') ?></td>
          <td><span class="badge badge-<?= e($item['status']) ?>"><?= e($statusLabels[$item['status']] ?? $item['status']) ?></span></td>
          <td>
            <div class="actions">
              <?php if ($item['status'] === 'pending'): ?>
              <form method="post" action="/leave/<?= (int) $item['id'] ?>/approve">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-success" type="submit">Setujui</button>
              </form>
              <form method="post" action="/leave/<?= (int) $item['id'] ?>/reject">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-danger" type="submit">Tolak</button>
              </form>
              <?php else: ?>
              <form method="post" action="/leave/<?= (int) $item['id'] ?>/delete" data-confirm="Hapus pengajuan ini?">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-ghost" type="submit">Hapus</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if ($requests === []): ?>
        <tr>
          <td colspan="7">
            <div class="empty">
              <h4>Belum ada pengajuan</h4>
              <p>Pengajuan izin, sakit, atau cuti akan muncul di sini.</p>
            </div>
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<dialog class="modal" id="leaveDialog">
  <form method="post" action="/leave/new">
    <?= csrf_field() ?>
    <div class="modal-head">
      <h3>Ajukan Izin / Cuti</h3>
      <button class="icon-btn" type="button" data-dialog-close aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="field full">
          <label for="l_employee">Karyawan</label>
          <select class="select" id="l_employee" name="employee_id" required>
            <option value="">Pilih karyawan...</option>
            <?php foreach ($employees as $employee): ?>
            <option value="<?= (int) $employee['id'] ?>"><?= e($employee['full_name']) ?> (<?= e($employee['employee_code']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="l_type">Jenis</label>
          <select class="select" id="l_type" name="leave_type">
            <option value="izin">Izin</option>
            <option value="sakit">Sakit</option>
            <option value="cuti">Cuti</option>
          </select>
        </div>
        <div class="field">
          <label for="l_start">Tanggal Mulai</label>
          <input class="input" type="date" id="l_start" name="start_date" value="<?= e($today) ?>" required>
        </div>
        <div class="field">
          <label for="l_end">Tanggal Selesai</label>
          <input class="input" type="date" id="l_end" name="end_date" value="<?= e($today) ?>" required>
        </div>
        <div class="field full">
          <label for="l_reason">Alasan</label>
          <textarea class="textarea" id="l_reason" name="reason" placeholder="Keterangan singkat..."></textarea>
        </div>
      </div>
      <div class="hint-box mt-16">Setelah disetujui, hari kerja pada periode ini otomatis ditandai sebagai izin/sakit/cuti dan tidak dihitung sebagai alpha pada laporan.</div>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" type="button" data-dialog-close>Batal</button>
      <button class="btn btn-primary" type="submit">Simpan Pengajuan</button>
    </div>
  </form>
</dialog>
