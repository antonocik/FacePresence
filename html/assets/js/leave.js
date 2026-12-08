(function () {
  'use strict';

  const { util, data } = window.FP;
  const ui = window.FP.ui;

  const TYPE_LABEL = { izin: 'Izin', sakit: 'Sakit', cuti: 'Cuti' };

  function daysInclusive(start, end) {
    if (!start || !end || end < start) return 0;
    let cursor = start;
    let count = 0;
    let guard = 0;
    while (cursor <= end && guard < 400) {
      count += 1;
      cursor = util.addDays(cursor, 1);
      guard += 1;
    }
    return count;
  }

  function view() {
    const leaves = [...data.state.leaves].sort((a, b) => (b.createdAt || '').localeCompare(a.createdAt || ''));
    const pending = leaves.filter((leave) => leave.status === 'pending').length;
    const approved = leaves.filter((leave) => leave.status === 'approved').length;

    const rows = leaves.length
      ? leaves.map((leave) => {
          const employee = data.employeeById(leave.employeeId) || { name: 'Karyawan dihapus', code: '-', department: '' };
          const actions = leave.status === 'pending'
            ? `<button class="btn btn-sm btn-success" type="button" data-action="leave-approve" data-id="${leave.id}">Setujui</button>
               <button class="btn btn-sm btn-ghost" type="button" data-action="leave-reject" data-id="${leave.id}">Tolak</button>`
            : `<button class="icon-btn" type="button" data-action="leave-delete" data-id="${leave.id}" title="Hapus">${ui.icon('trash', 16)}</button>`;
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
              <td><span class="badge badge-${ui.esc(leave.type)}">${ui.esc(TYPE_LABEL[leave.type] || leave.type)}</span></td>
              <td class="nowrap">${util.fmtDate(leave.startDate)} – ${util.fmtDate(leave.endDate)}</td>
              <td class="tabular">${daysInclusive(leave.startDate, leave.endDate)} hari</td>
              <td style="max-width:260px">${ui.esc(leave.reason || '-')}</td>
              <td>${ui.statusBadge(leave.status)}</td>
              <td><div class="flex gap-6" style="flex-wrap:wrap">${actions}</div></td>
            </tr>`;
        }).join('')
      : `<tr><td colspan="7"><div class="empty"><h4>Belum ada pengajuan</h4><p>Ajukan izin, sakit, atau cuti untuk karyawan.</p></div></td></tr>`;

    return ui.layout('Izin & Cuti', 'leave', `
      <div class="page-head">
        <div>
          <h1>Izin &amp; Cuti</h1>
          <p class="sub">${pending} menunggu persetujuan · ${approved} disetujui</p>
        </div>
        <div class="page-actions">
          <button class="btn btn-primary" type="button" data-action="leave-new">${ui.icon('plus', 16)} Ajukan Izin/Cuti</button>
        </div>
      </div>

      <div class="card mt-18">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Karyawan</th><th>Jenis</th><th>Tanggal</th><th>Durasi</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>${rows}</tbody>
          </table>
        </div>
      </div>`);
  }

  function createModal() {
    const employees = data.state.employees
      .filter((employee) => employee.active)
      .map((employee) => `<option value="${employee.id}">${ui.esc(employee.name)} (${ui.esc(employee.code)})</option>`)
      .join('');

    ui.openModal('Ajukan Izin / Cuti', `
      <form id="leaveForm" data-form="leave-create">
        <div class="form-grid">
          <div class="field full">
            <label for="leaveEmployee">Karyawan</label>
            <select class="input" id="leaveEmployee" name="employeeId" required>${employees}</select>
          </div>
          <div class="field">
            <label for="leaveType">Jenis</label>
            <select class="input" id="leaveType" name="type">
              <option value="izin">Izin</option>
              <option value="sakit">Sakit</option>
              <option value="cuti">Cuti</option>
            </select>
          </div>
          <div class="field">
            <label for="leaveStart">Mulai</label>
            <input class="input" type="date" id="leaveStart" name="startDate" value="${util.todayISO()}" required>
          </div>
          <div class="field">
            <label for="leaveEnd">Selesai</label>
            <input class="input" type="date" id="leaveEnd" name="endDate" value="${util.todayISO()}" required>
          </div>
          <div class="field full">
            <label for="leaveReason">Alasan</label>
            <textarea class="input textarea" id="leaveReason" name="reason" rows="3" placeholder="Jelaskan alasan pengajuan"></textarea>
          </div>
        </div>
      </form>`, `
        <button class="btn btn-ghost" type="button" data-action="modal-close">Batal</button>
        <button class="btn btn-primary" type="submit" form="leaveForm">Simpan Pengajuan</button>`);
  }

  async function applyLeave(leave) {
    const dates = util.workdaysBetween(leave.startDate, leave.endDate);
    for (const date of dates) {
      const existing = data.attendanceFor(leave.employeeId, date);
      if (existing && existing.checkIn) continue;
      const index = data.state.attendances.findIndex(
        (record) => Number(record.employeeId) === Number(leave.employeeId) && record.date === date
      );
      const payload = {
        employeeId: leave.employeeId,
        date,
        checkIn: '',
        checkOut: '',
        status: leave.type,
        method: 'izin',
        confidence: null,
        note: `leave:${leave.id}`,
      };
      if (index >= 0) {
        data.state.attendances[index] = { ...data.state.attendances[index], ...payload };
      } else {
        data.state.attendances.push({ id: data.nextId(data.state.attendances), ...payload });
      }
    }
    await data.save();
  }

  async function clearLeave(leave) {
    data.state.attendances = data.state.attendances.filter((record) => record.note !== `leave:${leave.id}`);
    await data.save();
  }

  window.FP.views.leave = view;

  window.FP.actions['leave-new'] = () => createModal();

  window.FP.handlers['leave-create'] = async (form) => {
    const formData = new FormData(form);
    const employeeId = Number(formData.get('employeeId'));
    const type = String(formData.get('type') || 'izin');
    const startDate = String(formData.get('startDate') || '');
    const endDate = String(formData.get('endDate') || '');

    if (!employeeId || !startDate || !endDate) throw new Error('Lengkapi karyawan dan tanggal.');
    if (endDate < startDate) throw new Error('Tanggal selesai tidak boleh sebelum tanggal mulai.');
    if (daysInclusive(startDate, endDate) > 120) throw new Error('Rentang pengajuan maksimal 120 hari.');

    data.state.leaves.push({
      id: data.nextId(data.state.leaves),
      employeeId,
      type,
      startDate,
      endDate,
      reason: String(formData.get('reason') || '').trim(),
      status: 'pending',
      createdAt: new Date().toISOString(),
    });
    await data.save();
    ui.closeModal();
    ui.toast('Pengajuan izin/cuti dibuat.', 'success');
    ui.render();
  };

  window.FP.actions['leave-approve'] = async (element) => {
    const leave = data.state.leaves.find((item) => Number(item.id) === Number(element.dataset.id));
    if (!leave) return;
    leave.status = 'approved';
    await applyLeave(leave);
    ui.toast('Pengajuan disetujui dan absensi diperbarui.', 'success');
    ui.render();
  };

  window.FP.actions['leave-reject'] = async (element) => {
    const leave = data.state.leaves.find((item) => Number(item.id) === Number(element.dataset.id));
    if (!leave) return;
    leave.status = 'rejected';
    await clearLeave(leave);
    ui.toast('Pengajuan ditolak.', 'success');
    ui.render();
  };

  window.FP.actions['leave-delete'] = async (element) => {
    const leave = data.state.leaves.find((item) => Number(item.id) === Number(element.dataset.id));
    if (!leave) return;
    if (!confirm('Hapus pengajuan ini beserta baris absensinya?')) return;
    await clearLeave(leave);
    data.state.leaves = data.state.leaves.filter((item) => item.id !== leave.id);
    await data.save();
    ui.toast('Pengajuan dihapus.', 'success');
    ui.render();
  };
})();
