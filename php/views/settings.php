<div class="page-head">
  <div>
    <h1>Pengaturan Sistem</h1>
    <p class="sub">Konfigurasi jam kerja, toleransi, dan pengenalan wajah</p>
  </div>
</div>

<div class="grid grid-2-1 items-start">
  <div class="card">
    <div class="card-head">
      <div>
        <h3>Pengaturan Umum</h3>
        <div class="sub">Berlaku untuk seluruh proses absensi</div>
      </div>
    </div>
    <div class="card-pad">
      <form method="post" action="/settings">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="field full">
            <label for="company_name">Nama Perusahaan / Instansi</label>
            <input class="input" id="company_name" name="company_name" value="<?= e($settings['company_name']) ?>" required>
          </div>
          <div class="field">
            <label for="work_start">Jam Masuk</label>
            <input class="input" type="time" id="work_start" name="work_start" value="<?= e($settings['work_start']) ?>" required>
          </div>
          <div class="field">
            <label for="work_end">Jam Pulang</label>
            <input class="input" type="time" id="work_end" name="work_end" value="<?= e($settings['work_end']) ?>" required>
          </div>
          <div class="field">
            <label for="late_tolerance">Toleransi Keterlambatan (menit)</label>
            <input class="input" type="number" id="late_tolerance" name="late_tolerance" min="0" max="180" value="<?= e($settings['late_tolerance']) ?>" required>
            <span class="hint">Absen setelah jam masuk + toleransi dihitung terlambat.</span>
          </div>
          <div class="field">
            <label for="timezone">Zona Waktu</label>
            <select class="select" id="timezone" name="timezone">
              <?php foreach ($timezones as $zone): ?>
              <option value="<?= e($zone) ?>" <?= $zone === $settings['timezone'] ? 'selected' : '' ?>><?= e($zone) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field full">
            <label>Hari Kerja</label>
            <div class="flex gap-10" style="flex-wrap:wrap;padding-top:4px">
              <?php foreach (WORK_DAY_NAMES as $day => $name): ?>
              <label class="check" style="background:var(--surface-2);border:1px solid var(--line);padding:7px 12px;border-radius:9px">
                <input type="checkbox" name="work_days[]" value="<?= (int) $day ?>" <?= in_array($day, $work_day_set, true) ? 'checked' : '' ?>>
                <?= e($name) ?>
              </label>
              <?php endforeach; ?>
            </div>
            <span class="hint">Hari kerja dipakai untuk perhitungan alpha dan penerapan izin.</span>
          </div>
          <div class="field">
            <label for="recognition_threshold">Ambang Pengenalan Wajah</label>
            <input class="input" type="number" id="recognition_threshold" name="recognition_threshold" min="30" max="95" value="<?= e($settings['recognition_threshold']) ?>" required>
            <span class="hint">30 = sangat ketat, 95 = longgar. Rekomendasi 55–70.</span>
          </div>
          <div class="field full">
            <label for="kiosk_message">Pesan di Layar Kiosk</label>
            <input class="input" id="kiosk_message" name="kiosk_message" value="<?= e($settings['kiosk_message']) ?>" maxlength="120">
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit">Simpan Pengaturan</button>
        </div>
      </form>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:18px">
    <div class="card">
      <div class="card-head">
        <div>
          <h3>Keamanan Akun</h3>
          <div class="sub">Ubah password administrator</div>
        </div>
      </div>
      <div class="card-pad">
        <form method="post" action="/settings/password">
          <?= csrf_field() ?>
          <div class="field" style="margin-bottom:13px">
            <label for="current_password">Password Saat Ini</label>
            <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
          </div>
          <div class="field" style="margin-bottom:13px">
            <label for="new_password">Password Baru</label>
            <input class="input" type="password" id="new_password" name="new_password" minlength="6" required autocomplete="new-password">
          </div>
          <div class="field" style="margin-bottom:16px">
            <label for="confirm_password">Konfirmasi Password Baru</label>
            <input class="input" type="password" id="confirm_password" name="confirm_password" minlength="6" required autocomplete="new-password">
          </div>
          <button class="btn btn-primary btn-block" type="submit">Perbarui Password</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <h3>Model Pengenalan Wajah</h3>
          <div class="sub">Latih ulang dari sampel tersimpan</div>
        </div>
      </div>
      <div class="card-pad">
        <p class="muted" style="font-size:12.5px;line-height:1.6">
          Model LBPH dilatih otomatis setiap kali sampel wajah karyawan ditambahkan. Gunakan tombol ini bila model terasa tidak akurat atau setelah pemulihan data.
        </p>
        <form method="post" action="/settings/retrain" style="margin-top:14px">
          <?= csrf_field() ?>
          <button class="btn btn-block" type="submit">Latih Ulang Model</button>
        </form>
      </div>
    </div>

    <div class="card card-pad">
      <div class="section-title">Informasi</div>
      <div class="stat-line"><span>Jam kerja</span><strong><?= e($settings['work_start']) ?> – <?= e($settings['work_end']) ?></strong></div>
      <div class="stat-line"><span>Toleransi</span><strong><?= e($settings['late_tolerance']) ?> menit</strong></div>
      <div class="stat-line"><span>Zona waktu</span><strong><?= e($settings['timezone']) ?></strong></div>
      <div class="stat-line"><span>Ambang wajah</span><strong><?= e($settings['recognition_threshold']) ?></strong></div>
      <div class="stat-line"><span>Database</span><strong>MySQL</strong></div>
      <div class="stat-line"><span>Host:Port</span><strong><?= e(config('db')['host']) ?>:<?= e(config('db')['port']) ?></strong></div>
      <div class="stat-line"><span>Nama database</span><strong><?= e(config('db')['name']) ?></strong></div>
    </div>
  </div>
</div>
