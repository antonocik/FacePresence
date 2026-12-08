(function () {
  'use strict';

  const { util, data } = window.FP;
  const ui = window.FP.ui;

  function firstOfMonth() {
    const today = util.todayISO();
    return today.slice(0, 8) + '01';
  }

  const filters = {
    start: firstOfMonth(),
    end: util.todayISO(),
    employee: '',
    status: '',
  };

  function filteredRecords() {
    return data.state.attendances
      .filter((record) => {
        if (filters.start && record.date < filters.start) return false;
        if (filters.end && record.date > filters.end) return false;
        if (filters.employee && Number(record.employeeId) !== Number(filters.employee)) return false;
        if (filters.status && record.status !== filters.status) return false;
        return true;
      })
      .sort((a, b) => (b.date + (b.checkIn || '')).localeCompare(a.date + (a.checkIn || '')));
  }

  function view(route) {
    const queryEmployee = route.query.get('employee');
    if (queryEmployee && !filters.employee) filters.employee = queryEmployee;

    const records = filteredRecords();
    const employees = data.state.employees;
    const options = employees
      .map((employee) => `<option value="${employee.id}" ${Number(filters.employee) === employee.id ? 'selected' : ''}>${ui.esc(employee.name)} (${ui.esc(employee.code)})</option>`)
      .join('');

    const rows = records.length
      ? records.slice(0, 300).map((record) => {
          const employee = data.employeeById(record.employeeId) || { name: 'Karyawan dihapus', code: '-', department: '', position: '' };
          return `
            <tr>
              <td>
                <div class="person">
                  ${ui.avatar(employee, 'sm')}
                  <div>
                    <div class="person-name">${ui.esc(employee.name)}</div>
                    <div class="person-sub">${ui.esc(employee.code)} · ${ui.esc(employee.department || '-')}</div>
                  </div>
                </div>
              </td>
              <td class="nowrap">${util.fmtDate(record.date)}</td>
              <td class="tabular">${ui.esc(record.checkIn || '-')}</td>
              <td class="tabular">${ui.esc(record.checkOut || '-')}</td>
              <td class="tabular">${util.fmtDuration(util.duration(record.checkIn, record.checkOut))}</td>
              <td>${ui.statusBadge(record.status)}</td>
              <td>${ui.methodBadge(record.method)}</td>
              <td class="tabular">${record.confidence ? `${record.confidence}%` : '-'}</td>
              <td class="muted" style="max-width:180px">${ui.esc(record.note || '')}</td>
              <td><button class="icon-btn" type="button" data-action="attendance-delete" data-id="${record.id}" title="Hapus">${ui.icon('trash', 16)}</button></td>
            </tr>`;
        }).join('')
      : `<tr><td colspan="10"><div class="empty"><h4>Tidak ada data absensi</h4><p>Ubah rentang tanggal atau tambahkan absensi manual.</p></div></td></tr>`;

    return ui.layout('Riwayat Absensi', 'attendance', `
      <div class="page-head">
        <div>
          <h1>Riwayat Absensi</h1>
          <p class="sub">${records.length} catatan pada rentang ${util.fmtDate(filters.start)} – ${util.fmtDate(filters.end)}</p>
        </div>
        <div class="page-actions">
          <button class="btn" type="button" data-action="attendance-export">${ui.icon('download', 16)} Ekspor CSV</button>
          <button class="btn btn-primary" type="button" data-action="attendance-manual">${ui.icon('plus', 16)} Absensi Manual</button>
        </div>
      </div>

      <div class="card card-pad">
        <form class="filter-bar" data-form="attendance-filter">
          <div class="field">
            <label for="start">Dari Tanggal</label>
            <input class="input" type="date" id="start" name="start" value="${filters.start}">
          </div>
          <div class="field">
            <label for="end">Sampai Tanggal</label>
            <input class="input" type="date" id="end" name="end" value="${filters.end}">
          </div>
          <div class="field" style="flex:1.4">
            <label for="employee">Karyawan</label>
            <select class="input" id="employee" name="employee">
              <option value="">Semua karyawan</option>
              ${options}
            </select>
          </div>
          <div class="field">
            <label for="status">Status</label>
            <select class="input" id="status" name="status">
              <option value="">Semua status</option>
              ${['hadir', 'terlambat', 'izin', 'sakit', 'cuti', 'alpha'].map((status) => `<option value="${status}" ${filters.status === status ? 'selected' : ''}>${status.charAt(0).toUpperCase() + status.slice(1)}</option>`).join('')}
            </select>
          </div>
          <div class="flex gap-6" style="align-items:flex-end">
            <button class="btn btn-primary" type="submit">Terapkan</button>
            <button class="btn btn-ghost" type="button" data-action="attendance-filter-reset">Reset</button>
          </div>
        </form>
      </div>

      <div class="card mt-18">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Karyawan</th><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Durasi</th><th>Status</th><th>Metode</th><th>Keyakinan</th><th>Catatan</th><th></th></tr></thead>
            <tbody>${rows}</tbody>
          </table>
        </div>
      </div>`);
  }

  function manualModal() {
    const employees = data.state.employees;
    const options = employees
      .map((employee) => `<option value="${employee.id}">${ui.esc(employee.name)} (${ui.esc(employee.code)})</option>`)
      .join('');

    ui.openModal('Absensi Manual', `
      <form id="manualForm" data-form="attendance-manual">
        <div class="form-grid">
          <div class="field full">
            <label for="manualEmployee">Karyawan</label>
            <select class="input" id="manualEmployee" name="employeeId" required>${options}</select>
          </div>
          <div class="field">
            <label for="manualDate">Tanggal</label>
            <input class="input" type="date" id="manualDate" name="date" value="${util.todayISO()}" required>
          </div>
          <div class="field">
            <label for="manualStatus">Status</label>
            <select class="input" id="manualStatus" name="status">
              <option value="hadir">Hadir</option>
              <option value="terlambat">Terlambat</option>
              <option value="izin">Izin</option>
              <option value="sakit">Sakit</option>
              <option value="cuti">Cuti</option>
              <option value="alpha">Alpha</option>
            </select>
          </div>
          <div class="field">
            <label for="manualIn">Jam Masuk</label>
            <input class="input" type="time" id="manualIn" name="checkIn" value="${data.state.settings.work_start}">
          </div>
          <div class="field">
            <label for="manualOut">Jam Pulang</label>
            <input class="input" type="time" id="manualOut" name="checkOut" value="${data.state.settings.work_end}">
          </div>
          <div class="field full">
            <label for="manualNote">Catatan</label>
            <input class="input" id="manualNote" name="note" placeholder="Opsional">
          </div>
        </div>
      </form>`, `
        <button class="btn btn-ghost" type="button" data-action="modal-close">Batal</button>
        <button class="btn btn-primary" type="submit" form="manualForm">Simpan Absensi</button>`);
  }

  function exportCsv() {
    const records = filteredRecords();
    const rows = [['Tanggal', 'Kode Karyawan', 'Nama', 'Departemen', 'Jabatan', 'Jam Masuk', 'Jam Pulang', 'Status', 'Metode', 'Keyakinan (%)', 'Catatan']];
    records.forEach((record) => {
      const employee = data.employeeById(record.employeeId) || { name: '-', code: '-', department: '-', position: '-' };
      rows.push([
        util.fmtDate(record.date),
        employee.code,
        employee.name,
        employee.department || '-',
        employee.position || '-',
        record.checkIn || '',
        record.checkOut || '',
        record.status,
        record.method,
        record.confidence || '',
        record.note || '',
      ]);
    });
    ui.downloadFile(`absensi_${filters.start}_${filters.end}.csv`, ui.csv(rows));
    ui.toast('Ekspor CSV dibuat.', 'success');
  }

  window.FP.views.attendance = view;

  window.FP.handlers['attendance-filter'] = (form) => {
    const formData = new FormData(form);
    filters.start = String(formData.get('start') || '');
    filters.end = String(formData.get('end') || '');
    filters.employee = String(formData.get('employee') || '');
    filters.status = String(formData.get('status') || '');
    ui.render();
  };

  window.FP.handlers['attendance-manual'] = async (form) => {
    const formData = new FormData(form);
    const employeeId = Number(formData.get('employeeId'));
    const date = String(formData.get('date') || '');
    const checkIn = String(formData.get('checkIn') || '');
    const checkOut = String(formData.get('checkOut') || '');
    let status = String(formData.get('status') || 'hadir');

    if (!employeeId || !date) throw new Error('Karyawan dan tanggal wajib diisi.');
    if (status === 'hadir' && checkIn && util.isLate(checkIn, data.state.settings)) status = 'terlambat';

    await data.upsertAttendance({
      employeeId,
      date,
      checkIn,
      checkOut,
      status,
      method: 'manual',
      confidence: null,
      note: String(formData.get('note') || '').trim(),
    });
    ui.closeModal();
    ui.toast('Absensi manual disimpan.', 'success');
    ui.render();
  };

  window.FP.actions['attendance-filter-reset'] = () => {
    filters.start = firstOfMonth();
    filters.end = util.todayISO();
    filters.employee = '';
    filters.status = '';
    if (location.hash.includes('?')) history.replaceState(null, '', '#/attendance');
    ui.render();
  };

  window.FP.actions['attendance-manual'] = () => manualModal();
  window.FP.actions['attendance-export'] = () => exportCsv();

  window.FP.actions['attendance-delete'] = async (element) => {
    const record = data.state.attendances.find((item) => Number(item.id) === Number(element.dataset.id));
    if (!record) return;
    const employee = data.employeeById(record.employeeId);
    if (!confirm(`Hapus absensi ${employee ? employee.name : ''} tanggal ${util.fmtDate(record.date)}?`)) return;
    await data.removeAttendance(record.id);
    ui.toast('Catatan absensi dihapus.', 'success');
    ui.render();
  };
})();
