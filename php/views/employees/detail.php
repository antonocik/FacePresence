<div class="page-head">
  <div>
    <h1><?= e($employee['full_name']) ?></h1>
    <p class="sub"><?= e($employee['position'] ?: 'Karyawan') ?> · <?= e($employee['department'] ?: 'Tanpa departemen') ?></p>
  </div>
  <div class="page-actions">
    <a class="btn" href="/employees">Kembali</a>
    <a class="btn btn-primary" href="/employees/<?= (int) $employee['id'] ?>/edit">Edit Data</a>
  </div>
</div>

<div class="grid grid-1-2">
  <div class="card profile-card">
    <div class="avatar avatar-lg">
      <span><?= e(initials($employee['full_name'])) ?></span>
      <?php if ($employee['face_label'] !== null): ?>
      <img src="/employees/<?= (int) $employee['id'] ?>/photo" alt="" onerror="this.remove()">
      <?php endif; ?>
    </div>
    <h2><?= e($employee['full_name']) ?></h2>
    <div class="role"><?= e($employee['position'] ?: 'Karyawan') ?></div>
    <div class="chip-row" style="justify-content:center;margin-top:12px">
      <?php if ((int) $employee['is_active'] === 1): ?>
      <span class="badge badge-approved">Aktif</span>
      <?php else: ?>
      <span class="badge badge-neutral">Nonaktif</span>
      <?php endif; ?>
      <?php if ($samples > 0): ?>
      <span class="badge badge-hadir">Wajah terdaftar</span>
      <?php else: ?>
      <span class="badge badge-pending">Wajah belum terdaftar</span>
      <?php endif; ?>
    </div>

    <div class="profile-meta">
      <div class="item"><span>Kode</span><strong><?= e($employee['employee_code']) ?></strong></div>
      <div class="item"><span>Departemen</span><strong><?= e($employee['department'] ?: '-') ?></strong></div>
      <div class="item"><span>Email</span><strong><?= e($employee['email'] ?: '-') ?></strong></div>
      <div class="item"><span>Telepon</span><strong><?= e($employee['phone'] ?: '-') ?></strong></div>
    </div>

    <div class="divider"></div>
    <div class="flex gap-10" style="justify-content:center;flex-wrap:wrap">
      <form method="post" action="/employees/<?= (int) $employee['id'] ?>/toggle">
        <?= csrf_field() ?>
        <button class="btn btn-sm" type="submit"><?= (int) $employee['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
      </form>
      <form method="post" action="/employees/<?= (int) $employee['id'] ?>/delete" data-confirm="Hapus karyawan <?= e($employee['full_name']) ?> beserta seluruh riwayat absensinya?">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-danger" type="submit">Hapus Karyawan</button>
      </form>
    </div>
  </div>

  <div class="card" id="enrollPanel" data-employee-id="<?= (int) $employee['id'] ?>">
    <div class="card-head">
      <div>
        <h3>Pendaftaran Wajah</h3>
        <div class="sub">Ambil 5 sampel wajah untuk mengenali karyawan di kiosk</div>
      </div>
      <div class="spacer"></div>
      <?php if ($samples > 0): ?>
      <span class="badge badge-hadir"><?= (int) $samples ?> sampel</span>
      <?php else: ?>
      <span class="badge badge-pending">Belum ada sampel</span>
      <?php endif; ?>
    </div>
    <div class="card-pad">
      <div class="camera-box" id="cameraBox">
        <video id="enrollVideo" autoplay playsinline muted hidden></video>
        <div class="camera-placeholder" id="cameraPlaceholder">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3.4"/></svg>
          <div>Kamera belum aktif</div>
        </div>
        <div class="camera-overlay" id="cameraOverlay" hidden>
          <div class="face-guide"></div>
        </div>
        <div class="camera-badge">Kamera pendaftaran</div>
      </div>

      <div class="capture-progress" id="captureProgress">
        <i></i><i></i><i></i><i></i><i></i>
      </div>

      <div class="alert" id="enrollMessage" hidden></div>

      <div class="flex gap-10 mt-10" style="flex-wrap:wrap;align-items:center">
        <button class="btn" id="startCameraBtn" type="button">Aktifkan Kamera</button>
        <button class="btn btn-primary" id="captureBtn" type="button" disabled>Ambil 5 Sampel</button>
        <label class="btn btn-ghost" style="cursor:pointer">
          Unggah Foto
          <input type="file" id="fileInput" accept="image/*" multiple hidden>
        </label>
        <?php if ($samples > 0): ?>
        <form method="post" action="/employees/<?= (int) $employee['id'] ?>/face/reset" data-confirm="Hapus semua sampel wajah <?= e($employee['full_name']) ?>? Karyawan tidak akan dikenali di kiosk sampai didaftarkan ulang." style="margin-left:auto">
          <?= csrf_field() ?>
          <button class="btn btn-danger btn-sm" type="submit">Reset Wajah</button>
        </form>
        <?php endif; ?>
      </div>

      <?php if ($samples > 0): ?>
      <div class="section-title mt-16">Sampel tersimpan</div>
      <div class="sample-strip">
        <?php for ($i = 0; $i < $samples; $i++): ?>
        <img src="/employees/<?= (int) $employee['id'] ?>/face/samples/<?= $i ?>" alt="Sampel <?= $i + 1 ?>" loading="lazy">
        <?php endfor; ?>
      </div>
      <?php endif; ?>

      <div class="hint-box mt-16">
        <strong>Tips pendaftaran:</strong> hadapkan wajah lurus ke kamera, pastikan pencahayaan cukup, lepas masker/kacamata gelap, dan ambil sampel di tempat yang sama seperti saat absen. Jika kamera tidak tersedia, gunakan <em>Unggah Foto</em> (1–8 foto wajah yang jelas).
      </div>
    </div>
  </div>
</div>

<div class="card mt-18">
  <div class="card-head">
    <div>
      <h3>Riwayat Absensi</h3>
      <div class="sub">30 catatan terakhir</div>
    </div>
    <div class="spacer"></div>
    <a class="btn btn-sm" href="/attendance?employee_id=<?= (int) $employee['id'] ?>">Lihat semua</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Masuk</th>
          <th>Pulang</th>
          <th>Durasi</th>
          <th>Status</th>
          <th>Metode</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($attendances as $record): ?>
        <?php
        $seconds = ($record['check_in'] && $record['check_out'])
            ? max(0, strtotime((string) $record['check_out']) - strtotime((string) $record['check_in']))
            : 0;
        ?>
        <tr>
          <td class="nowrap"><?= e(tanggal($record['date'])) ?></td>
          <td class="tabular"><?= e(jam($record['check_in'])) ?></td>
          <td class="tabular"><?= e(jam($record['check_out'])) ?></td>
          <td class="tabular"><?= e(durasi($seconds)) ?></td>
          <td><span class="badge badge-<?= e($record['status']) ?>"><?= e(status_label($record['status'])) ?></span></td>
          <td class="muted"><?= e(ucfirst($record['method'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if ($attendances === []): ?>
        <tr>
          <td colspan="6"><div class="empty"><p>Belum ada riwayat absensi.</p></div></td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="/static/js/enroll.js"></script>
