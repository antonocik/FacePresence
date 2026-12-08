(function () {
  'use strict';

  const { util, data, face } = window.FP;
  const ui = window.FP.ui;
  const filters = { search: '', department: '', status: '' };

  const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

  async function detectWithRetry(input, tries = 2) {
    for (let attempt = 0; attempt < tries; attempt += 1) {
      const detection = await face.detect(input, { robust: attempt > 0 });
      if (detection) return detection;
      if (attempt < tries - 1) await sleep(250);
    }
    return null;
  }

  function employeeRows(employees) {
    if (!employees.length) {
      return `<tr><td colspan="6"><div class="empty"><h4>Belum ada karyawan</h4><p>Tambahkan karyawan baru untuk mulai mendaftarkan wajah.</p></div></td></tr>`;
    }
    return employees.map((employee) => `
      <tr>
        <td>
          <div class="person">
            ${ui.avatar(employee, 'sm')}
            <div>
              <div class="person-name">${ui.esc(employee.name)}</div>
              <div class="person-sub">${ui.esc(employee.code)} · ${ui.esc(employee.email || '-')}</div>
            </div>
          </div>
        </td>
        <td>${ui.esc(employee.department || '-')}</td>
        <td>${ui.esc(employee.position || '-')}</td>
        <td>${employee.descriptors && employee.descriptors.length
          ? `<span class="badge badge-hadir">Terdaftar</span>`
          : `<span class="badge badge-pending">Belum</span>`}</td>
        <td>${employee.active ? '<span class="badge badge-approved">Aktif</span>' : '<span class="badge badge-neutral">Nonaktif</span>'}</td>
        <td>
          <div class="flex gap-6">
            <a class="btn btn-sm" href="#/employees/${employee.id}">Detail</a>
            <a class="btn btn-sm btn-ghost" href="#/employees/${employee.id}/edit">Edit</a>
          </div>
        </td>
      </tr>`).join('');
  }

  function listView() {
    const employees = data.state.employees;
    const departments = [...new Set(employees.map((employee) => employee.department).filter(Boolean))].sort();

    const filtered = employees.filter((employee) => {
      const haystack = `${employee.name} ${employee.code} ${employee.position}`.toLowerCase();
      if (filters.search && !haystack.includes(filters.search.toLowerCase())) return false;
      if (filters.department && employee.department !== filters.department) return false;
      if (filters.status === 'active' && !employee.active) return false;
      if (filters.status === 'inactive' && employee.active) return false;
      return true;
    });

    return ui.layout('Karyawan', 'employees', `
      <div class="page-head">
        <div>
          <h1>Data Karyawan</h1>
          <p class="sub">${filtered.length} karyawan ditampilkan · kelola data dan pendaftaran wajah</p>
        </div>
        <div class="page-actions">
          <a class="btn btn-primary" href="#/employees/new">${ui.icon('plus', 18)} Tambah Karyawan</a>
        </div>
      </div>

      <div class="card card-pad">
        <form class="filter-bar" data-form="employee-filter">
          <div class="field" style="flex:2">
            <label for="search">Cari</label>
            <input class="input" id="search" name="search" value="${ui.esc(filters.search)}" placeholder="Nama, kode, atau jabatan...">
          </div>
          <div class="field">
            <label for="department">Departemen</label>
            <select class="input" id="department" name="department">
              <option value="">Semua departemen</option>
              ${departments.map((department) => `<option value="${ui.esc(department)}" ${filters.department === department ? 'selected' : ''}>${ui.esc(department)}</option>`).join('')}
            </select>
          </div>
          <div class="field">
            <label for="status">Status</label>
            <select class="input" id="status" name="status">
              <option value="">Semua status</option>
              <option value="active" ${filters.status === 'active' ? 'selected' : ''}>Aktif</option>
              <option value="inactive" ${filters.status === 'inactive' ? 'selected' : ''}>Nonaktif</option>
            </select>
          </div>
          <div class="flex gap-6" style="align-items:flex-end">
            <button class="btn btn-primary" type="submit">${ui.icon('search', 16)} Terapkan</button>
            <button class="btn btn-ghost" type="button" data-action="employee-filter-reset">Reset</button>
          </div>
        </form>
      </div>

      <div class="card mt-18">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Karyawan</th><th>Departemen</th><th>Jabatan</th><th>Wajah</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>${employeeRows(filtered)}</tbody>
          </table>
        </div>
      </div>`);
  }

  function formView(employee) {
    const isNew = !employee;
    const value = employee || {
      id: '',
      code: '',
      name: '',
      department: '',
      position: '',
      email: '',
      phone: '',
      active: true,
    };

    return ui.layout(isNew ? 'Tambah Karyawan' : 'Edit Karyawan', 'employees', `
      <div class="page-head">
        <div>
          <h1>${isNew ? 'Tambah Karyawan' : 'Edit Karyawan'}</h1>
          <p class="sub">${isNew ? 'Lengkapi data karyawan, lalu daftarkan wajahnya.' : 'Perbarui informasi karyawan.'}</p>
        </div>
        <div class="page-actions">
          <a class="btn" href="${isNew ? '#/employees' : `#/employees/${value.id}`}">${ui.icon('back', 16)} Kembali</a>
        </div>
      </div>

      <div class="card card-pad">
        <form data-form="employee">
          <input type="hidden" name="id" value="${value.id}">
          <div class="form-grid">
            <div class="field">
              <label for="employee_code">Kode Karyawan <span style="color:#dc2626">*</span></label>
              <input class="input" id="employee_code" name="code" value="${ui.esc(value.code)}" placeholder="Contoh: EMP-001" required>
            </div>
            <div class="field">
              <label for="full_name">Nama Lengkap <span style="color:#dc2626">*</span></label>
              <input class="input" id="full_name" name="name" value="${ui.esc(value.name)}" placeholder="Nama lengkap karyawan" required>
            </div>
            <div class="field">
              <label for="department">Departemen</label>
              <input class="input" id="department" name="department" value="${ui.esc(value.department)}" placeholder="Contoh: Operasional" list="department-list">
              <datalist id="department-list">
                <option value="Manajemen"><option value="SDM"><option value="Keuangan">
                <option value="Operasional"><option value="Pemasaran"><option value="Teknologi">
              </datalist>
            </div>
            <div class="field">
              <label for="position">Jabatan</label>
              <input class="input" id="position" name="position" value="${ui.esc(value.position)}" placeholder="Contoh: Staff Admin">
            </div>
            <div class="field">
              <label for="email">Email</label>
              <input class="input" type="email" id="email" name="email" value="${ui.esc(value.email)}" placeholder="nama@perusahaan.com">
            </div>
            <div class="field">
              <label for="phone">Nomor Telepon</label>
              <input class="input" id="phone" name="phone" value="${ui.esc(value.phone)}" placeholder="08xxxxxxxxxx">
            </div>
            <div class="field full">
              <label class="check">
                <input type="checkbox" name="active" ${value.active ? 'checked' : ''}>
                Karyawan aktif (dapat melakukan absensi)
              </label>
            </div>
          </div>
          <div class="form-actions">
            <a class="btn btn-ghost" href="#/employees">Batal</a>
            <button class="btn btn-primary" type="submit">${isNew ? 'Simpan & Lanjut Daftarkan Wajah' : 'Simpan Perubahan'}</button>
          </div>
        </form>
      </div>

      ${isNew ? `<div class="hint-box mt-18"><strong>Langkah berikutnya:</strong> setelah data tersimpan, Anda akan diarahkan ke halaman detail untuk mengambil sampel wajah melalui kamera atau unggah foto.</div>` : ''}
    `);
  }

  function detailView(employee) {
    if (!employee) {
      return ui.layout('Karyawan tidak ditemukan', 'employees', `
        <div class="empty" style="padding:60px 20px"><h4>Karyawan tidak ditemukan</h4><p>Data mungkin sudah dihapus.</p><a class="btn btn-primary mt-16" href="#/employees">Kembali</a></div>`);
    }

    const records = data.state.attendances
      .filter((record) => record.employeeId === employee.id)
      .sort((a, b) => b.date.localeCompare(a.date))
      .slice(0, 30);

    const historyRows = records.length
      ? records.map((record) => `
          <tr>
            <td class="nowrap">${util.fmtDate(record.date)}</td>
            <td class="tabular">${ui.esc(record.checkIn || '-')}</td>
            <td class="tabular">${ui.esc(record.checkOut || '-')}</td>
            <td class="tabular">${util.fmtDuration(util.duration(record.checkIn, record.checkOut))}</td>
            <td>${ui.statusBadge(record.status)}</td>
            <td class="muted">${ui.esc(record.method)}</td>
          </tr>`).join('')
      : `<tr><td colspan="6"><div class="empty"><p>Belum ada riwayat absensi.</p></div></td></tr>`;

    const samples = employee.samplePhotos || [];
    const sampleStrip = samples.length
      ? `<div class="section-title mt-16">Sampel tersimpan</div><div class="sample-strip">${samples.map((photo) => `<img src="${ui.esc(photo)}" alt="Sampel wajah">`).join('')}</div>`
      : '';

    const canCapture = (employee.descriptors || []).length < 5;

    return ui.layout(employee.name, 'employees', `
      <div class="page-head">
        <div>
          <h1>${ui.esc(employee.name)}</h1>
          <p class="sub">${ui.esc(employee.position || 'Karyawan')} · ${ui.esc(employee.department || 'Tanpa departemen')}</p>
        </div>
        <div class="page-actions">
          <a class="btn" href="#/employees">${ui.icon('back', 16)} Kembali</a>
          <a class="btn btn-primary" href="#/employees/${employee.id}/edit">Edit Data</a>
        </div>
      </div>

      <div class="grid grid-1-2">
        <div class="card profile-card">
          ${ui.avatar(employee, 'lg')}
          <h2>${ui.esc(employee.name)}</h2>
          <div class="role">${ui.esc(employee.position || 'Karyawan')}</div>
          <div class="chip-row" style="justify-content:center;margin-top:12px">
            ${employee.active ? '<span class="badge badge-approved">Aktif</span>' : '<span class="badge badge-neutral">Nonaktif</span>'}
            ${(employee.descriptors || []).length ? '<span class="badge badge-hadir">Wajah terdaftar</span>' : '<span class="badge badge-pending">Wajah belum terdaftar</span>'}
          </div>
          <div class="profile-meta">
            <div class="item"><span>Kode</span><strong>${ui.esc(employee.code)}</strong></div>
            <div class="item"><span>Departemen</span><strong>${ui.esc(employee.department || '-')}</strong></div>
            <div class="item"><span>Email</span><strong>${ui.esc(employee.email || '-')}</strong></div>
            <div class="item"><span>Telepon</span><strong>${ui.esc(employee.phone || '-')}</strong></div>
          </div>
          <div class="divider"></div>
          <div class="flex gap-10" style="justify-content:center;flex-wrap:wrap">
            <button class="btn btn-sm" type="button" data-action="employee-toggle" data-id="${employee.id}">${employee.active ? 'Nonaktifkan' : 'Aktifkan'}</button>
            <button class="btn btn-sm btn-danger" type="button" data-action="employee-delete" data-id="${employee.id}">Hapus Karyawan</button>
          </div>
        </div>

        <div class="card" id="enrollPanel" data-employee-id="${employee.id}">
          <div class="card-head">
            <div><h3>Pendaftaran Wajah</h3><div class="sub">Ambil hingga 5 sampel wajah untuk dikenali di kiosk</div></div>
            <div class="spacer"></div>
            ${(employee.descriptors || []).length ? `<span class="badge badge-hadir">${(employee.descriptors || []).length} sampel</span>` : '<span class="badge badge-pending">Belum ada sampel</span>'}
          </div>
          <div class="card-pad">
            <div class="camera-box" id="cameraBox">
              <video id="enrollVideo" autoplay playsinline muted hidden></video>
              <div class="camera-placeholder" id="cameraPlaceholder">
                ${ui.icon('camera', 34)}
                <div>Kamera belum aktif</div>
              </div>
              <div class="camera-overlay" id="cameraOverlay" hidden><div class="face-guide"></div></div>
              <div class="camera-badge">Kamera pendaftaran</div>
            </div>

            <div class="capture-progress" id="captureProgress"><i></i><i></i><i></i><i></i><i></i></div>
            <div class="alert" id="enrollMessage" hidden></div>

            <div class="flex gap-10 mt-10" style="flex-wrap:wrap;align-items:center">
              <button class="btn" id="startCameraBtn" type="button">Aktifkan Kamera</button>
              <button class="btn btn-primary" id="captureBtn" type="button" ${canCapture ? '' : 'disabled'}>Ambil Sampel</button>
              <label class="btn btn-ghost" style="cursor:pointer">
                Unggah Foto
                <input type="file" id="fileInput" accept="image/*" multiple hidden>
              </label>
              ${(employee.descriptors || []).length ? `<button class="btn btn-danger btn-sm" type="button" data-action="face-reset" data-id="${employee.id}" style="margin-left:auto">Reset Wajah</button>` : ''}
            </div>

            ${sampleStrip}

            <div class="hint-box mt-16">
              <strong>Tips pendaftaran:</strong> hadapkan wajah lurus ke kamera, pastikan pencahayaan cukup, lepas masker/kacamata gelap, dan ambil sampel di tempat yang sama seperti saat absen. Jika kamera tidak tersedia, gunakan <em>Unggah Foto</em>.
            </div>
          </div>
        </div>
      </div>

      <div class="card mt-18">
        <div class="card-head">
          <div><h3>Riwayat Absensi</h3><div class="sub">30 catatan terakhir</div></div>
          <div class="spacer"></div>
          <a class="btn btn-sm" href="#/attendance?employee=${employee.id}">Lihat semua</a>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Durasi</th><th>Status</th><th>Metode</th></tr></thead>
            <tbody>${historyRows}</tbody>
          </table>
        </div>
      </div>`);
  }

  function view(route) {
    const parts = route.parts;
    if (!parts[1]) return listView();
    if (parts[1] === 'new') return formView(null);
    const employee = data.employeeById(parts[1]);
    if (parts[2] === 'edit') return formView(employee);
    return detailView(employee);
  }

  function showMessage(element, text, type = 'info') {
    element.hidden = false;
    element.className = `alert alert-${type}`;
    element.textContent = text;
  }

  async function initEnroll(employeeId) {
    const panel = document.getElementById('enrollPanel');
    if (!panel) return;

    const employee = data.employeeById(employeeId);
    if (!employee) return;

    const video = document.getElementById('enrollVideo');
    const placeholder = document.getElementById('cameraPlaceholder');
    const overlay = document.getElementById('cameraOverlay');
    const startButton = document.getElementById('startCameraBtn');
    const captureButton = document.getElementById('captureBtn');
    const fileInput = document.getElementById('fileInput');
    const message = document.getElementById('enrollMessage');
    const progress = [...document.querySelectorAll('#captureProgress i')];

    let stream = null;
    let descriptors = [...(employee.descriptors || [])];
    let photos = [...(employee.samplePhotos || [])];

    const updateProgress = () => {
      progress.forEach((element, index) => element.classList.toggle('done', index < descriptors.length));
    };
    updateProgress();

    startButton.addEventListener('click', async () => {
      try {
        showMessage(message, 'Meminta izin kamera...', 'info');
        video.hidden = false;
        placeholder.hidden = true;
        overlay.hidden = false;
        stream = await face.startCamera(video);
        showMessage(message, 'Kamera aktif. Posisikan wajah di dalam panduan.', 'success');
      } catch (error) {
        video.hidden = true;
        placeholder.hidden = false;
        overlay.hidden = true;
        showMessage(message, error.message, 'danger');
      }
    });

    captureButton.addEventListener('click', async () => {
      if (!stream) {
        showMessage(message, 'Aktifkan kamera terlebih dahulu.', 'danger');
        return;
      }
      captureButton.disabled = true;
      try {
        showMessage(message, 'Memuat model wajah...', 'info');
        await face.load();
        let added = 0;
        for (let index = descriptors.length; index < 5; index += 1) {
          showMessage(message, 'Mendeteksi wajah...', 'info');
          const detection = await detectWithRetry(video, 2);
          if (!detection) {
            showMessage(message, 'Wajah tidak terdeteksi. Dekatkan wajah, hadap kamera, dan pastikan cahaya cukup.', 'danger');
            break;
          }
          descriptors.push(Array.from(detection.descriptor));
          photos.push(face.capturePhoto(video));
          added += 1;
          updateProgress();
          await sleep(300);
        }
        if (added > 0) {
          await data.setFace(employeeId, descriptors, photos);
          showMessage(message, `${added} sampel tersimpan. Total ${descriptors.length} sampel.`, 'success');
          setTimeout(() => ui.render(), 900);
        }
      } catch (error) {
        showMessage(message, error.message, 'danger');
      } finally {
        captureButton.disabled = descriptors.length >= 5;
      }
    });

    fileInput.addEventListener('change', async () => {
      const files = [...fileInput.files];
      if (!files.length) return;
      try {
        showMessage(message, 'Memuat model wajah...', 'info');
        await face.load();
        let added = 0;
        for (const file of files) {
          if (descriptors.length >= 5) break;
          showMessage(message, `Memproses ${file.name}...`, 'info');
          const dataUrl = await face.fileToDataURL(file);
          const image = await face.loadImage(dataUrl);
          const detection = await face.detect(image, { robust: true });
          if (!detection) continue;
          descriptors.push(Array.from(detection.descriptor));
          photos.push(face.resizeImage(image));
          added += 1;
          updateProgress();
        }
        if (added > 0) {
          await data.setFace(employeeId, descriptors, photos);
          showMessage(message, `${added} sampel dari foto tersimpan. Total ${descriptors.length} sampel.`, 'success');
          setTimeout(() => ui.render(), 900);
        } else {
          showMessage(message, 'Tidak ada wajah yang terdeteksi pada foto. Gunakan foto wajah yang jelas.', 'danger');
        }
      } catch (error) {
        showMessage(message, error.message, 'danger');
      } finally {
        fileInput.value = '';
      }
    });
  }

  window.FP.views.employees = view;
  window.FP.init.employees = (route) => {
    if (route.parts[2] === undefined && route.parts[1] && route.parts[1] !== 'new') {
      initEnroll(Number(route.parts[1]));
    }
  };

  window.FP.handlers['employee-filter'] = (form) => {
    const formData = new FormData(form);
    filters.search = String(formData.get('search') || '');
    filters.department = String(formData.get('department') || '');
    filters.status = String(formData.get('status') || '');
    ui.render();
  };

  window.FP.actions['employee-filter-reset'] = () => {
    filters.search = '';
    filters.department = '';
    filters.status = '';
    ui.render();
  };

  window.FP.handlers.employee = async (form) => {
    const formData = new FormData(form);
    const id = Number(formData.get('id')) || null;
    const code = String(formData.get('code') || '').trim();
    const name = String(formData.get('name') || '').trim();

    if (!code || !name) throw new Error('Kode dan nama karyawan wajib diisi.');

    const duplicate = data.state.employees.find(
      (employee) => employee.code.toLowerCase() === code.toLowerCase() && employee.id !== id
    );
    if (duplicate) throw new Error(`Kode ${code} sudah dipakai oleh ${duplicate.name}.`);

    const payload = {
      code,
      name,
      department: String(formData.get('department') || '').trim(),
      position: String(formData.get('position') || '').trim(),
      email: String(formData.get('email') || '').trim(),
      phone: String(formData.get('phone') || '').trim(),
      active: formData.get('active') === 'on',
    };

    let employee;
    if (id) {
      employee = data.employeeById(id);
      if (!employee) throw new Error('Karyawan tidak ditemukan.');
      Object.assign(employee, payload);
    } else {
      employee = {
        id: data.nextId(data.state.employees),
        ...payload,
        photo: null,
        descriptors: [],
        samplePhotos: [],
        sampleCount: 0,
        createdAt: new Date().toISOString(),
      };
      data.state.employees.push(employee);
    }

    await data.save();
    ui.toast(id ? 'Data karyawan diperbarui.' : 'Karyawan baru ditambahkan.', 'success');
    location.hash = `#/employees/${employee.id}`;
  };

  window.FP.actions['employee-toggle'] = async (element) => {
    const employee = data.employeeById(element.dataset.id);
    if (!employee) return;
    employee.active = !employee.active;
    await data.save();
    ui.toast(`${employee.name} ${employee.active ? 'diaktifkan' : 'dinonaktifkan'}.`, 'success');
    ui.render();
  };

  window.FP.actions['employee-delete'] = async (element) => {
    const employee = data.employeeById(element.dataset.id);
    if (!employee) return;
    if (!confirm(`Hapus ${employee.name} beserta seluruh riwayat absensinya?`)) return;
    await data.removeEmployee(employee.id);
    ui.toast('Karyawan dihapus.', 'success');
    location.hash = '#/employees';
  };

  window.FP.actions['face-reset'] = async (element) => {
    const employee = data.employeeById(element.dataset.id);
    if (!employee) return;
    if (!confirm(`Hapus semua sampel wajah ${employee.name}? Karyawan tidak akan dikenali di kiosk sampai didaftarkan ulang.`)) return;
    await data.resetFace(employee.id);
    ui.toast('Sampel wajah dihapus.', 'success');
    ui.render();
  };
})();
