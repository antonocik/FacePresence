<?php
$exportQuery = http_build_query([
    'start' => $start,
    'end' => $end,
    'employee_id' => $employee_id,
    'status' => $status,
]);
?>
<div class="page-head">
  <div>
    <h1>Riwayat Absensi</h1>
    <p class="sub"><?= e(tanggal_singkat($start)) ?> — <?= e(tanggal_singkat($end)) ?></p>
  </div>
  <div class="page-actions">
    <a class="btn" href="/attendance/export.csv?<?= e($exportQuery) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
      Ekspor CSV
    </a>
    <button class="btn btn-primary" type="button" data-dialog-open="manualDialog">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      Input Manual
    </button>
  </div>
</div>

<div class="card card-pad" style="margin-bottom:18px">
  <form class="filter-bar" method="get" action="/attendance">
    <div class="field">
      <label for="start">Dari tanggal</label>
      <input class="input" type="date" id="start" name="start" value="<?= e($start) ?>">
    </div>
    <div class="field">
      <label for="end">Sampai tanggal</label>
      <input class="input" type="date" id="end" name="end" value="<?= e($end) ?>">
    </div>
    <div class="field grow">
      <label for="employee_id">Karyawan</label>
      <select class="select" id="employee_id" name="employee_id">
        <option value="">Semua karyawan</option>
        <?php foreach ($employees as $employee): ?>
        <option value="<?= (int) $employee['id'] ?>" <?= $employee_id === (string) $employee['id'] ? 'selected' : '' ?>><?= e($employee['full_name']) ?> (<?= e($employee['employee_code']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select class="select" id="status" name="status">
        <option value="">Semua status</option>
        <?php foreach (STATUS_LABELS as $value => $label): ?>
        <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-primary" type="submit">Terapkan</button>
    <a class="btn btn-ghost" href="/attendance">Reset</a>
  </form>
</div>

<div class="chip-row" style="margin-bottom:18px">
  <span class="chip">Total <strong><?= (int) $summary['total'] ?></strong> catatan</span>
  <span class="chip">Hadir <strong><?= (int) $summary['present'] ?></strong></span>
  <span class="chip">Terlambat <strong><?= (int) $summary['late'] ?></strong></span>
  <span class="chip">Izin/Cuti <strong><?= (int) $summary['leave'] ?></strong></span>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Karyawan</th>
          <th>Masuk</th>
          <th>Pulang</th>
          <th>Durasi</th>
          <th>Status</th>
          <th>Metode</th>
          <th>Keyakinan</th>
          <th class="right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($records as $record): ?>
        <?php
        $seconds = ($record['check_in'] && $record['check_out'])
            ? max(0, strtotime((string) $record['check_out']) - strtotime((string) $record['check_in']))
            : 0;
        ?>
        <tr>
          <td class="nowrap">
            <div class="strong"><?= e(tanggal_singkat($record['date'])) ?></div>
            <div class="sub"><?= e(HARI[(int) date('N', strtotime((string) $record['date'])) - 1]) ?></div>
          </td>
          <td>
            <div class="person">
              <div class="avatar avatar-sm">
                <span><?= e(initials($record['full_name'])) ?></span>
                <?php if ($record['face_label'] !== null): ?>
                <img src="/employees/<?= (int) $record['employee_id'] ?>/photo" alt="" onerror="this.remove()">
                <?php endif; ?>
              </div>
              <div>
                <div class="person-name"><?= e($record['full_name']) ?></div>
                <div class="person-sub"><?= e($record['employee_code']) ?></div>
              </div>
            </div>
          </td>
          <td class="tabular"><?= e(jam($record['check_in'])) ?></td>
          <td class="tabular"><?= e(jam($record['check_out'])) ?></td>
          <td class="tabular"><?= e(durasi($seconds)) ?></td>
          <td><span class="badge badge-<?= e($record['status']) ?>"><?= e(status_label($record['status'])) ?></span></td>
          <td>
            <?php if ($record['method'] === 'face'): ?><span class="badge badge-primary">Wajah</span>
            <?php elseif ($record['method'] === 'manual'): ?><span class="badge badge-neutral">Manual</span>
            <?php else: ?><span class="badge badge-neutral"><?= e(ucfirst($record['method'])) ?></span><?php endif; ?>
          </td>
          <td class="tabular muted"><?= $record['confidence'] !== null ? e(number_format((float) $record['confidence'], 1)) . '%' : '-' ?></td>
          <td>
            <div class="actions">
              <form method="post" action="/attendance/<?= (int) $record['id'] ?>/delete" data-confirm="Hapus catatan absensi <?= e($record['full_name']) ?> tanggal <?= e(tanggal_singkat($record['date'])) ?>?">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if ($records === []): ?>
        <tr>
          <td colspan="9">
            <div class="empty">
              <h4>Tidak ada data absensi</h4>
              <p>Ubah filter tanggal atau tambahkan absensi secara manual.</p>
            </div>
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<dialog class="modal" id="manualDialog">
  <form method="post" action="/attendance/manual">
    <?= csrf_field() ?>
    <div class="modal-head">
      <h3>Input Absensi Manual</h3>
      <button class="icon-btn" type="button" data-dialog-close aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="field full">
          <label for="m_employee">Karyawan</label>
          <select class="select" id="m_employee" name="employee_id" required>
            <option value="">Pilih karyawan...</option>
            <?php foreach ($employees as $employee): ?>
            <option value="<?= (int) $employee['id'] ?>"><?= e($employee['full_name']) ?> (<?= e($employee['employee_code']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="m_date">Tanggal</label>
          <input class="input" type="date" id="m_date" name="date" value="<?= e($today) ?>" required>
        </div>
        <div class="field">
          <label for="m_status">Status</label>
          <select class="select" id="m_status" name="status">
            <option value="hadir">Hadir</option>
            <option value="terlambat">Terlambat</option>
            <option value="izin">Izin</option>
            <option value="sakit">Sakit</option>
            <option value="cuti">Cuti</option>
          </select>
        </div>
        <div class="field">
          <label for="m_in">Jam Masuk</label>
          <input class="input" type="time" id="m_in" name="check_in">
        </div>
        <div class="field">
          <label for="m_out">Jam Pulang</label>
          <input class="input" type="time" id="m_out" name="check_out">
        </div>
        <div class="field full">
          <label for="m_note">Catatan</label>
          <textarea class="textarea" id="m_note" name="note" placeholder="Opsional, misalnya: lupa absen / koreksi data"></textarea>
        </div>
      </div>
      <div class="hint-box mt-16">Status <strong>Hadir</strong> akan otomatis menjadi <strong>Terlambat</strong> bila jam masuk melewati batas toleransi pada pengaturan.</div>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" type="button" data-dialog-close>Batal</button>
      <button class="btn btn-primary" type="submit">Simpan Absensi</button>
    </div>
  </form>
</dialog>
