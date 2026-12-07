(function () {
  'use strict';

  const { util, data } = window.FP;
  const ui = window.FP.ui;

  let reportMonth = util.todayISO().slice(0, 7);

  function monthLabel(month) {
    const [year, mon] = month.split('-').map(Number);
    return `${util.MONTH_LONG[mon - 1]} ${year}`;
  }

  function reportRows() {
    const today = util.todayISO();
    const currentMonth = today.slice(0, 7);
    const expected = util.workdaysInMonth(reportMonth, reportMonth === currentMonth);
    const employees = data.state.employees.filter((employee) => employee.active);

    return employees.map((employee) => {
      const records = data.state.attendances.filter(
        (record) => record.employeeId === employee.id && record.date.startsWith(reportMonth)
      );
      const count = (status) => records.filter((record) => record.status === status).length;
      const hadir = count('hadir');
      const terlambat = count('terlambat');
      const izin = count('izin');
      const sakit = count('sakit');
      const cuti = count('cuti');
      const totalMinutes = records.reduce((sum, record) => sum + util.duration(record.checkIn, record.checkOut), 0);
      const attended = hadir + terlambat;
      const leave = izin + sakit + cuti;
      const alpha = Math.max(0, expected - attended - leave);
      const rate = expected ? Math.min(100, Math.round(((attended + leave) / expected) * 100)) : 0;
      return { employee, hadir, terlambat, izin, sakit, cuti, alpha, totalMinutes, rate };
    });
  }

  function view() {
    const rows = reportRows();
    const average = rows.length ? Math.round(rows.reduce((sum, row) => sum + row.rate, 0) / rows.length) : 0;
    const totalLate = rows.reduce((sum, row) => sum + row.terlambat, 0);
    const totalMinutes = rows.reduce((sum, row) => sum + row.totalMinutes, 0);

    const tableRows = rows.length
      ? rows.map((row) => `
          <tr>
            <td>
              <div class="person">
                ${ui.avatar(row.employee, 'sm')}
                <div>
                  <div class="person-name">${ui.esc(row.employee.name)}</div>
                  <div class="person-sub">${ui.esc(row.employee.code)} · ${ui.esc(row.employee.department || '-')}</div>
                </div>
              </div>
            </td>
            <td class="tabular">${row.hadir}</td>
            <td class="tabular">${row.terlambat}</td>
            <td class="tabular">${row.izin}</td>
            <td class="tabular">${row.sakit}</td>
            <td class="tabular">${row.cuti}</td>
            <td class="tabular">${row.alpha}</td>
            <td class="tabular">${util.fmtDuration(row.totalMinutes)}</td>
            <td>
              <div class="flex items-center gap-10">
                <div class="progress" style="width:80px"><span style="width:${row.rate}%"></span></div>
                <strong class="tabular">${row.rate}%</strong>
              </div>
            </td>
          </tr>`).join('')
      : `<tr><td colspan="9"><div class="empty"><h4>Belum ada data</h4><p>Belum ada karyawan aktif atau absensi pada bulan ini.</p></div></td></tr>`;

    return ui.layout('Laporan', 'reports', `
      <div class="page-head">
        <div>
          <h1>Laporan Bulanan</h1>
          <p class="sub">Rekap kehadiran ${monthLabel(reportMonth)}</p>
        </div>
        <div class="page-actions">
          <button class="btn" type="button" data-action="report-export">${ui.icon('download', 16)} Ekspor CSV</button>
        </div>
      </div>

      <div class="card card-pad">
        <form class="filter-bar" data-form="report-month">
          <div class="field">
            <label for="month">Bulan</label>
            <input class="input" type="month" id="month" name="month" value="${reportMonth}">
          </div>
          <div class="flex gap-6" style="align-items:flex-end">
            <button class="btn btn-primary" type="submit">Tampilkan</button>
          </div>
        </form>
      </div>

      <div class="grid grid-4 mt-18">
        <div class="card stat-card">
          <div class="stat-top"><div class="stat-icon indigo">${ui.icon('users')}</div><div class="stat-label">Karyawan Aktif</div></div>
          <div class="stat-value">${rows.length} <small>orang</small></div>
          <div class="stat-foot">Bulan ${monthLabel(reportMonth)}</div>
        </div>
        <div class="card stat-card">
          <div class="stat-top"><div class="stat-icon green">${ui.icon('chart')}</div><div class="stat-label">Rata-rata Kehadiran</div></div>
          <div class="stat-value">${average}%</div>
          <div class="stat-foot">Dari hari kerja bulan ini</div>
        </div>
        <div class="card stat-card">
          <div class="stat-top"><div class="stat-icon amber">${ui.icon('clock')}</div><div class="stat-label">Total Terlambat</div></div>
          <div class="stat-value">${totalLate} <small>kali</small></div>
          <div class="stat-foot">Seluruh karyawan</div>
        </div>
        <div class="card stat-card">
          <div class="stat-top"><div class="stat-icon sky">${ui.icon('clipboard')}</div><div class="stat-label">Total Jam Kerja</div></div>
          <div class="stat-value">${Math.round(totalMinutes / 60)} <small>jam</small></div>
          <div class="stat-foot">Akumulasi masuk–pulang</div>
        </div>
      </div>

      <div class="card mt-18">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Karyawan</th><th>Hadir</th><th>Terlambat</th><th>Izin</th><th>Sakit</th><th>Cuti</th><th>Alpha</th><th>Jam Kerja</th><th>Kehadiran</th></tr></thead>
            <tbody>${tableRows}</tbody>
          </table>
        </div>
      </div>`);
  }

  function exportCsv() {
    const rows = [['Kode Karyawan', 'Nama', 'Departemen', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Total Jam Kerja', 'Kehadiran (%)']];
    reportRows().forEach((row) => {
      rows.push([
        row.employee.code,
        row.employee.name,
        row.employee.department || '-',
        row.hadir,
        row.terlambat,
        row.izin,
        row.sakit,
        row.cuti,
        row.alpha,
        (row.totalMinutes / 60).toFixed(1),
        row.rate,
      ]);
    });
    ui.downloadFile(`rekap_absensi_${reportMonth}.csv`, ui.csv(rows));
    ui.toast('Ekspor laporan dibuat.', 'success');
  }

  window.FP.views.reports = view;

  window.FP.handlers['report-month'] = (form) => {
    const formData = new FormData(form);
    const month = String(formData.get('month') || '');
    if (month) reportMonth = month;
    ui.render();
  };

  window.FP.actions['report-export'] = () => exportCsv();
})();
