(function () {
  'use strict';

  const { util, data } = window.FP;
  const ui = window.FP.ui;

  const TIMEZONES = [
    ['Asia/Jakarta', 'WIB — Asia/Jakarta'],
    ['Asia/Makassar', 'WITA — Asia/Makassar'],
    ['Asia/Jayapura', 'WIT — Asia/Jayapura'],
    ['UTC', 'UTC'],
  ];

  const DAY_LABELS = [
    [1, 'Senin'], [2, 'Selasa'], [3, 'Rabu'], [4, 'Kamis'], [5, 'Jumat'], [6, 'Sabtu'], [7, 'Minggu'],
  ];

  function readText(file) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(String(reader.result || ''));
      reader.onerror = () => reject(new Error('Gagal membaca berkas.'));
      reader.readAsText(file);
    });
  }

  function view() {
    const settings = data.state.settings;
    const sizeKb = (data.storageSize() / 1024).toFixed(1);
    const mysql = data.storageMode === 'mysql';

    return ui.layout('Pengaturan', 'settings', `
      <div class="page-head">
        <div>
          <h1>Pengaturan</h1>
          <p class="sub">Atur identitas perusahaan, jam kerja, dan preferensi kiosk.</p>
        </div>
      </div>

      <div class="grid grid-1-2">
        <div class="card">
          <div class="card-head"><div><h3>Profil &amp; Jam Kerja</h3><div class="sub">Berlaku untuk seluruh perhitungan absensi</div></div></div>
          <div class="card-pad">
            <form data-form="settings">
              <div class="form-grid">
                <div class="field full">
                  <label for="companyName">Nama Perusahaan</label>
                  <input class="input" id="companyName" name="company_name" value="${ui.esc(settings.company_name)}" required>
                </div>
                <div class="field">
                  <label for="workStart">Jam Masuk</label>
                  <input class="input" type="time" id="workStart" name="work_start" value="${settings.work_start}" required>
                </div>
                <div class="field">
                  <label for="workEnd">Jam Pulang</label>
                  <input class="input" type="time" id="workEnd" name="work_end" value="${settings.work_end}" required>
                </div>
                <div class="field">
                  <label for="lateTolerance">Toleransi Keterlambatan (menit)</label>
                  <input class="input" type="number" id="lateTolerance" name="late_tolerance" min="0" max="120" value="${settings.late_tolerance}" required>
                </div>
                <div class="field">
                  <label for="timezone">Zona Waktu</label>
                  <select class="input" id="timezone" name="timezone">
                    ${TIMEZONES.map(([value, label]) => `<option value="${value}" ${settings.timezone === value ? 'selected' : ''}>${label}</option>`).join('')}
                  </select>
                </div>
                <div class="field full">
                  <label>Hari Kerja</label>
                  <div class="flex gap-10" style="flex-wrap:wrap">
                    ${DAY_LABELS.map(([value, label]) => `
                      <label class="check" style="margin:0">
                        <input type="checkbox" name="work_days" value="${value}" ${settings.work_days.includes(value) ? 'checked' : ''}>
                        ${label}
                      </label>`).join('')}
                  </div>
                </div>
                <div class="field full">
                  <label for="faceThreshold">Ambang Pengenalan Wajah <span id="faceThresholdValue" class="muted">${settings.face_threshold.toFixed(2)}</span></label>
                  <input type="range" id="faceThreshold" name="face_threshold" min="0.3" max="0.7" step="0.05" value="${settings.face_threshold}" style="width:100%">
                  <div class="muted" style="font-size:12px">Nilai lebih kecil = lebih ketat. Rekomendasi 0.50.</div>
                </div>
                <div class="field full">
                  <label for="kioskMessage">Pesan Kiosk</label>
                  <input class="input" id="kioskMessage" name="kiosk_message" value="${ui.esc(settings.kiosk_message)}">
                </div>
              </div>
              <div class="form-actions">
                <button class="btn btn-primary" type="submit">Simpan Pengaturan</button>
              </div>
            </form>
          </div>
        </div>

        <div>
          <div class="card">
            <div class="card-head"><div><h3>Ubah Password</h3><div class="sub">Password panel administrator</div></div></div>
            <div class="card-pad">
              <form data-form="password">
                <div class="field">
                  <label for="currentPassword">Password Saat Ini</label>
                  <input class="input" type="password" id="currentPassword" name="current" autocomplete="current-password" required>
                </div>
                <div class="field">
                  <label for="newPassword">Password Baru</label>
                  <input class="input" type="password" id="newPassword" name="next" autocomplete="new-password" minlength="6" required>
                </div>
                <div class="field">
                  <label for="confirmPassword">Ulangi Password Baru</label>
                  <input class="input" type="password" id="confirmPassword" name="confirm" autocomplete="new-password" minlength="6" required>
                </div>
                <button class="btn btn-primary" type="submit">Perbarui Password</button>
              </form>
            </div>
          </div>

          <div class="card mt-18">
            <div class="card-head"><div><h3>Data Aplikasi</h3><div class="sub">${sizeKb} KB ${mysql ? 'disinkronkan ke MySQL' : 'tersimpan di localStorage'}</div></div></div>
            <div class="card-pad">
              <p class="muted" style="font-size:13px;margin-bottom:14px">${mysql ? 'Data tersimpan di server MySQL dan dapat diakses dari perangkat lain yang terhubung ke server ini.' : 'Data hanya tersimpan di browser ini. Ekspor backup secara berkala bila ingin memindahkan data ke perangkat lain.'}</p>
              <div class="flex gap-10" style="flex-wrap:wrap">
                <button class="btn" type="button" data-action="settings-export">${ui.icon('download', 16)} Ekspor Backup</button>
                <button class="btn" type="button" data-action="settings-import">${ui.icon('upload', 16)} Impor Backup</button>
                <button class="btn btn-danger" type="button" data-action="settings-reset">${ui.icon('refresh', 16)} Reset Data Demo</button>
                <input type="file" id="importFile" accept="application/json,.json" hidden>
              </div>
              <div class="hint-box mt-16">
                <strong>Catatan keamanan:</strong> ${mysql ? 'Login dan data diverifikasi oleh server MySQL. Gunakan HTTPS dan ganti password default sebelum dipakai produksi.' : 'Aplikasi berjalan sepenuhnya di browser tanpa server. Login dan data dapat diubah oleh siapa pun yang memiliki akses ke browser ini.'}
              </div>
            </div>
          </div>
        </div>
      </div>`);
  }

  window.FP.views.settings = view;

  window.FP.init.settings = () => {
    const threshold = document.getElementById('faceThreshold');
    const label = document.getElementById('faceThresholdValue');
    if (threshold && label) {
      threshold.addEventListener('input', () => { label.textContent = Number(threshold.value).toFixed(2); });
    }

    const importFile = document.getElementById('importFile');
    if (importFile) {
      importFile.addEventListener('change', async () => {
        const file = importFile.files[0];
        if (!file) return;
        try {
          const text = await readText(file);
          if (!confirm('Impor backup akan mengganti seluruh data saat ini. Lanjutkan?')) {
            importFile.value = '';
            return;
          }
          await data.importJSON(text);
          ui.toast('Backup berhasil diimpor.', 'success');
          ui.render();
        } catch (error) {
          ui.toast(error.message || 'Berkas backup tidak valid.', 'danger');
          importFile.value = '';
        }
      });
    }
  };

  window.FP.handlers.settings = async (form) => {
    const formData = new FormData(form);
    const workDays = formData.getAll('work_days').map(Number);
    if (!workDays.length) throw new Error('Pilih minimal satu hari kerja.');

    const workStart = String(formData.get('work_start') || '');
    const workEnd = String(formData.get('work_end') || '');
    if (util.minutes(workEnd) <= util.minutes(workStart)) throw new Error('Jam pulang harus setelah jam masuk.');

    data.state.settings = {
      ...data.state.settings,
      company_name: String(formData.get('company_name') || '').trim() || 'Perusahaan',
      work_start: workStart,
      work_end: workEnd,
      late_tolerance: Number(formData.get('late_tolerance')) || 0,
      work_days: workDays.sort((a, b) => a - b),
      timezone: String(formData.get('timezone') || 'Asia/Jakarta'),
      face_threshold: Number(formData.get('face_threshold')) || 0.5,
      kiosk_message: String(formData.get('kiosk_message') || '').trim(),
    };
    await data.save();
    ui.toast('Pengaturan disimpan.', 'success');
    ui.render();
  };

  window.FP.handlers.password = async (form) => {
    const formData = new FormData(form);
    const current = String(formData.get('current') || '');
    const next = String(formData.get('next') || '');
    const confirm = String(formData.get('confirm') || '');

    if (next.length < 6) throw new Error('Password baru minimal 6 karakter.');
    if (next !== confirm) throw new Error('Konfirmasi password tidak sama.');

    await data.changePassword(current, next);
    form.reset();
    ui.toast('Password berhasil diperbarui.', 'success');
  };

  window.FP.actions['settings-export'] = () => {
    ui.downloadFile('facepresence-backup.json', data.exportJSON(), 'application/json');
    ui.toast('Backup JSON dibuat.', 'success');
  };

  window.FP.actions['settings-import'] = () => {
    const input = document.getElementById('importFile');
    if (input) input.click();
  };

  window.FP.actions['settings-reset'] = async () => {
    if (!confirm('Reset seluruh data ke kondisi demo? Data saat ini akan hilang.')) return;
    await data.resetDemo();
    ui.toast('Data demo dipulihkan.', 'success');
    location.hash = '#/dashboard';
    ui.render();
  };
})();
