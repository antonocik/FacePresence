<div class="page-head">
  <div>
    <h1>Data Karyawan</h1>
    <p class="sub"><?= count($employees) ?> karyawan ditampilkan · kelola data dan pendaftaran wajah</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-primary" href="/employees/new">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      Tambah Karyawan
    </a>
  </div>
</div>

<div class="card card-pad" style="margin-bottom:18px">
  <form class="filter-bar" method="get" action="/employees">
    <div class="field grow">
      <label for="q">Cari</label>
      <input class="input" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama, kode, atau jabatan...">
    </div>
    <div class="field">
      <label for="department">Departemen</label>
      <select class="select" id="department" name="department">
        <option value="">Semua departemen</option>
        <?php foreach ($departments as $item): ?>
        <option value="<?= e($item) ?>" <?= $item === $department ? 'selected' : '' ?>><?= e($item) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select class="select" id="status" name="status">
        <option value="">Semua status</option>
        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option>
        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
      </select>
    </div>
    <button class="btn btn-primary" type="submit">Terapkan</button>
    <a class="btn btn-ghost" href="/employees">Reset</a>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Departemen</th>
          <th>Jabatan</th>
          <th>Wajah</th>
          <th>Status</th>
          <th class="right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($employees as $employee): ?>
        <tr>
          <td>
            <div class="person">
              <div class="avatar">
                <span><?= e(initials($employee['full_name'])) ?></span>
                <?php if ($employee['face_label'] !== null): ?>
                <img src="/employees/<?= (int) $employee['id'] ?>/photo" alt="" onerror="this.remove()">
                <?php endif; ?>
              </div>
              <div>
                <div class="person-name"><?= e($employee['full_name']) ?></div>
                <div class="person-sub"><?= e($employee['employee_code']) ?><?= $employee['email'] ? ' · ' . e($employee['email']) : '' ?></div>
              </div>
            </div>
          </td>
          <td><?= e($employee['department'] ?: '-') ?></td>
          <td><?= e($employee['position'] ?: '-') ?></td>
          <td>
            <?php if ($employee['face_label'] !== null && in_array((int) $employee['face_label'], $face_labels, true)): ?>
            <span class="badge badge-hadir">Terdaftar</span>
            <?php else: ?>
            <span class="badge badge-pending">Belum</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ((int) $employee['is_active'] === 1): ?>
            <span class="badge badge-approved">Aktif</span>
            <?php else: ?>
            <span class="badge badge-neutral">Nonaktif</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="actions">
              <a class="btn btn-sm" href="/employees/<?= (int) $employee['id'] ?>">Detail</a>
              <a class="btn btn-sm btn-ghost" href="/employees/<?= (int) $employee['id'] ?>/edit">Edit</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if ($employees === []): ?>
        <tr>
          <td colspan="6">
            <div class="empty">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              <h4>Belum ada karyawan</h4>
              <p>Tambahkan karyawan pertama untuk mulai menggunakan absensi wajah.</p>
              <a class="btn btn-primary mt-16" href="/employees/new">Tambah Karyawan</a>
            </div>
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
