(function () {
  'use strict';

  const KEY = 'facepresence.html.v1';
  const DAY_SHORT = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
  const DAY_LONG = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
  const MONTH_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const MONTH_LONG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  const pad = (value) => String(value).padStart(2, '0');

  function todayISO(date = new Date()) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
  }

  function parseISO(iso) {
    const [year, month, day] = String(iso).split('-').map(Number);
    return new Date(year, (month || 1) - 1, day || 1);
  }

  function addDays(iso, days) {
    const date = parseISO(iso);
    date.setDate(date.getDate() + days);
    return todayISO(date);
  }

  function fmtDate(iso, short = false) {
    if (!iso) return '-';
    const date = parseISO(iso);
    if (short) return `${date.getDate()} ${MONTH_SHORT[date.getMonth()]}`;
    return `${pad(date.getDate())} ${MONTH_SHORT[date.getMonth()]} ${date.getFullYear()}`;
  }

  function fmtDateLong(iso) {
    if (!iso) return '-';
    const date = parseISO(iso);
    return `${DAY_LONG[weekdayIndex(iso)]}, ${date.getDate()} ${MONTH_LONG[date.getMonth()]} ${date.getFullYear()}`;
  }

  function weekdayIndex(iso) {
    return (parseISO(iso).getDay() + 6) % 7;
  }

  function isWorkday(iso, settings) {
    const days = Array.isArray(settings.work_days) ? settings.work_days : [1, 2, 3, 4, 5];
    return days.includes(weekdayIndex(iso) + 1);
  }

  function minutes(hhmm) {
    if (!hhmm) return null;
    const [hour, minute] = String(hhmm).split(':').map(Number);
    return hour * 60 + minute;
  }

  function hhmm(totalMinutes) {
    const value = ((totalMinutes % 1440) + 1440) % 1440;
    return `${pad(Math.floor(value / 60))}:${pad(value % 60)}`;
  }

  function nowHM(date = new Date()) {
    return `${pad(date.getHours())}:${pad(date.getMinutes())}`;
  }

  function isLate(checkIn, settings) {
    if (!checkIn) return false;
    const limit = minutes(settings.work_start) + Number(settings.late_tolerance || 0);
    return minutes(checkIn) > limit;
  }

  function duration(checkIn, checkOut) {
    if (!checkIn || !checkOut) return 0;
    return Math.max(0, minutes(checkOut) - minutes(checkIn));
  }

  function fmtDuration(totalMinutes) {
    if (!totalMinutes) return '-';
    return `${Math.floor(totalMinutes / 60)}j ${pad(totalMinutes % 60)}m`;
  }

  function monthDays(month) {
    const [year, mon] = String(month).split('-').map(Number);
    return new Date(year, mon, 0).getDate();
  }

  function workdaysInMonth(month, uptoToday = false) {
    const [year, mon] = String(month).split('-').map(Number);
    const total = monthDays(month);
    const today = todayISO();
    let count = 0;
    for (let day = 1; day <= total; day += 1) {
      const iso = `${year}-${pad(mon)}-${pad(day)}`;
      if (uptoToday && iso > today) break;
      if (isWorkday(iso, state.settings)) count += 1;
    }
    return count;
  }

  function workdaysBetween(start, end) {
    const days = [];
    let cursor = start;
    let guard = 0;
    while (cursor <= end && guard < 120) {
      if (isWorkday(cursor, state.settings)) days.push(cursor);
      cursor = addDays(cursor, 1);
      guard += 1;
    }
    return days;
  }

  function initials(name) {
    return String(name || '?')
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((part) => part[0] || '')
      .join('')
      .toUpperCase();
  }

  function seededRandom(seed) {
    let value = seed >>> 0;
    return () => {
      value = (value * 1664525 + 1013904223) >>> 0;
      return value / 4294967296;
    };
  }

  const DEFAULT_SETTINGS = {
    company_name: 'PT Nusantara Digital',
    work_start: '08:00',
    work_end: '17:00',
    late_tolerance: 10,
    work_days: [1, 2, 3, 4, 5],
    timezone: 'Asia/Jakarta',
    kiosk_message: 'Hadapkan wajah Anda ke kamera untuk absen',
    face_threshold: 0.5,
  };

  const EMPLOYEE_SEED = [
    ['EMP-001', 'Budi Santoso', 'Teknologi', 'Software Engineer', 'budi@nusantara.co.id', '0812-3456-7801'],
    ['EMP-002', 'Siti Aminah', 'SDM', 'HR Officer', 'siti@nusantara.co.id', '0812-3456-7802'],
    ['EMP-003', 'Agus Wijaya', 'Keuangan', 'Accountant', 'agus@nusantara.co.id', '0812-3456-7803'],
    ['EMP-004', 'Dewi Lestari', 'Pemasaran', 'Marketing Specialist', 'dewi@nusantara.co.id', '0812-3456-7804'],
    ['EMP-005', 'Rizky Pratama', 'Operasional', 'Supervisor', 'rizky@nusantara.co.id', '0812-3456-7805'],
    ['EMP-006', 'Nur Aisyah', 'Teknologi', 'QA Engineer', 'nur@nusantara.co.id', '0812-3456-7806'],
    ['EMP-007', 'Hendra Gunawan', 'Operasional', 'Staff Gudang', 'hendra@nusantara.co.id', '0812-3456-7807'],
    ['EMP-008', 'Maya Putri', 'SDM', 'Recruiter', 'maya@nusantara.co.id', '0812-3456-7808'],
  ];

  function seedState() {
    const settings = { ...DEFAULT_SETTINGS };
    const today = todayISO();
    const now = new Date().toISOString();
    const employees = EMPLOYEE_SEED.map((row, index) => ({
      id: index + 1,
      code: row[0],
      name: row[1],
      department: row[2],
      position: row[3],
      email: row[4],
      phone: row[5],
      active: true,
      photo: null,
      descriptors: [],
      samplePhotos: [],
      sampleCount: 0,
      createdAt: now,
    }));

    const random = seededRandom(20261207);
    const attendances = [];
    let attendanceId = 1;

    for (let offset = 29; offset >= 0; offset -= 1) {
      const date = addDays(today, -offset);
      if (date !== today && !isWorkday(date, settings)) continue;

      for (const employee of employees) {
        if (date === today) {
          if (employee.id === 7 || employee.id === 8) continue;
        } else if (random() > 0.93) {
          continue;
        }

        const checkInMinutes = 7 * 60 + 35 + Math.floor(random() * 55);
        const checkIn = hhmm(checkInMinutes);
        const staysInOffice = date === today && employee.id === 6;
        const checkOut = staysInOffice ? '' : hhmm(16 * 60 + 45 + Math.floor(random() * 55));

        attendances.push({
          id: attendanceId++,
          employeeId: employee.id,
          date,
          checkIn,
          checkOut,
          status: isLate(checkIn, settings) ? 'terlambat' : 'hadir',
          method: 'face',
          confidence: 86 + Math.floor(random() * 13),
          note: '',
        });
      }
    }

    attendances.push({
      id: attendanceId++,
      employeeId: 7,
      date: today,
      checkIn: '',
      checkOut: '',
      status: 'cuti',
      method: 'izin',
      confidence: null,
      note: 'leave:1',
    });

    const leaves = [
      {
        id: 1,
        employeeId: 7,
        type: 'cuti',
        startDate: today,
        endDate: today,
        reason: 'Cuti tahunan',
        status: 'approved',
        createdAt: now,
      },
      {
        id: 2,
        employeeId: 2,
        type: 'izin',
        startDate: addDays(today, 3),
        endDate: addDays(today, 3),
        reason: 'Keperluan keluarga',
        status: 'pending',
        createdAt: now,
      },
    ];

    return {
      version: 1,
      settings,
      admin: { username: 'admin', password: 'admin123', name: 'Administrator' },
      employees,
      attendances,
      leaves,
      meta: { createdAt: now, updatedAt: now },
    };
  }

  function normalize(raw) {
    const source = raw && typeof raw === 'object' ? raw : {};
    const settings = { ...DEFAULT_SETTINGS, ...(source.settings || {}) };
    settings.work_days = Array.isArray(settings.work_days) ? settings.work_days.map(Number) : [1, 2, 3, 4, 5];
    settings.late_tolerance = Number(settings.late_tolerance) || 0;
    settings.face_threshold = Number(settings.face_threshold) || 0.5;

    const employees = (Array.isArray(source.employees) ? source.employees : []).map((employee, index) => ({
      id: Number(employee.id) || index + 1,
      code: String(employee.code || `EMP-${pad(index + 1)}`),
      name: String(employee.name || 'Tanpa Nama'),
      department: String(employee.department || ''),
      position: String(employee.position || ''),
      email: String(employee.email || ''),
      phone: String(employee.phone || ''),
      active: employee.active !== false,
      photo: employee.photo || null,
      descriptors: Array.isArray(employee.descriptors) ? employee.descriptors.filter(Array.isArray) : [],
      samplePhotos: Array.isArray(employee.samplePhotos) ? employee.samplePhotos.slice(0, 6) : [],
      sampleCount: Number(employee.sampleCount) || (Array.isArray(employee.descriptors) ? employee.descriptors.length : 0),
      createdAt: employee.createdAt || new Date().toISOString(),
    }));

    const attendances = (Array.isArray(source.attendances) ? source.attendances : []).map((record, index) => ({
      id: Number(record.id) || index + 1,
      employeeId: Number(record.employeeId),
      date: String(record.date || ''),
      checkIn: record.checkIn || '',
      checkOut: record.checkOut || '',
      status: String(record.status || 'hadir'),
      method: String(record.method || 'manual'),
      confidence: record.confidence === null || record.confidence === undefined ? null : Number(record.confidence),
      note: String(record.note || ''),
    }));

    const leaves = (Array.isArray(source.leaves) ? source.leaves : []).map((leave, index) => ({
      id: Number(leave.id) || index + 1,
      employeeId: Number(leave.employeeId),
      type: String(leave.type || 'izin'),
      startDate: String(leave.startDate || ''),
      endDate: String(leave.endDate || ''),
      reason: String(leave.reason || ''),
      status: String(leave.status || 'pending'),
      createdAt: leave.createdAt || new Date().toISOString(),
    }));

    return {
      version: 1,
      settings,
      admin: {
        username: String((source.admin && source.admin.username) || 'admin'),
        password: source.admin && source.admin.password ? String(source.admin.password) : '',
        name: String((source.admin && source.admin.name) || 'Administrator'),
      },
      employees,
      attendances,
      leaves,
      meta: source.meta || { createdAt: new Date().toISOString(), updatedAt: new Date().toISOString() },
    };
  }

  function loadLocalState() {
    try {
      const raw = localStorage.getItem(KEY);
      if (!raw) return seedState();
      return normalize(JSON.parse(raw));
    } catch (error) {
      console.warn('Data localStorage tidak valid, memakai data demo.', error);
      return seedState();
    }
  }

  let state = loadLocalState();
  let mode = 'local';
  let authenticated = false;

  function apiClient() {
    const client = window.FP && window.FP.api;
    return client && client.enabled ? client : null;
  }

  function isKioskRoute() {
    return String(location.hash || '').startsWith('#/kiosk');
  }

  async function loadAdminState() {
    const client = apiClient();
    if (!client) return;
    const payload = await client.loadState();
    if (payload.empty) {
      state = seedState();
      state.meta = { ...(state.meta || {}), seeded: true };
      delete state.admin.password;
      await client.saveState(state);
    } else {
      state = normalize(payload.state || payload);
    }
  }

  async function init() {
    const client = window.FP && window.FP.api;
    if (!client || !(await client.detect())) {
      mode = 'local';
      state = loadLocalState();
      authenticated = sessionStorage.getItem('fp.logged') === '1';
      return mode;
    }

    if (isKioskRoute()) {
      try {
        const payload = await client.kioskState();
        state = normalize(payload.state || payload);
        mode = 'kiosk';
        authenticated = false;
        return mode;
      } catch (error) {
        console.warn('Gagal memuat data kiosk dari MySQL.', error);
      }
    }

    try {
      const session = await client.session();
      if (session.authenticated) {
        await loadAdminState();
        mode = 'admin';
        authenticated = true;
        sessionStorage.setItem('fp.logged', '1');
        return mode;
      }
    } catch (error) {
      console.warn('Gagal memeriksa sesi MySQL.', error);
    }

    mode = 'api-guest';
    authenticated = false;
    state = seedState();
    sessionStorage.removeItem('fp.logged');
    return mode;
  }

  async function login(username, password) {
    const client = apiClient();
    if (client && mode !== 'local') {
      await client.login(username, password);
      mode = 'admin';
      authenticated = true;
      sessionStorage.setItem('fp.logged', '1');
      await loadAdminState();
      return true;
    }
    if (username === state.admin.username && password === state.admin.password) {
      authenticated = true;
      sessionStorage.setItem('fp.logged', '1');
      return true;
    }
    return false;
  }

  async function logout() {
    const client = apiClient();
    if (client) {
      try {
        await client.logout();
      } catch (error) {
        console.warn('Logout server gagal.', error);
      }
    }
    authenticated = false;
    sessionStorage.removeItem('fp.logged');
    state = seedState();
    mode = client ? 'api-guest' : 'local';
  }

  async function changePassword(current, next) {
    const client = apiClient();
    if (client && mode === 'admin') {
      await client.changePassword(current, next);
      return;
    }
    if (current !== state.admin.password) {
      throw new Error('Password saat ini salah.');
    }
    state.admin.password = next;
    await save();
  }

  async function save() {
    state.meta = state.meta || {};
    state.meta.updatedAt = new Date().toISOString();
    try {
      localStorage.setItem(KEY, JSON.stringify(state));
    } catch (error) {
      console.error('Gagal menyimpan cache lokal', error);
    }
    const client = apiClient();
    if (mode === 'admin' && client) {
      try {
        await client.saveState(state);
      } catch (error) {
        if (error.status === 401) {
          authenticated = false;
          mode = 'api-guest';
          sessionStorage.removeItem('fp.logged');
          if (!isKioskRoute()) location.hash = '#/login';
        }
        throw error;
      }
    }
    return true;
  }

  function nextId(list) {
    return list.reduce((max, item) => Math.max(max, Number(item.id) || 0), 0) + 1;
  }

  function employeeById(id) {
    return state.employees.find((employee) => Number(employee.id) === Number(id)) || null;
  }

  function attendanceFor(employeeId, date) {
    return state.attendances.find(
      (record) => Number(record.employeeId) === Number(employeeId) && record.date === date
    ) || null;
  }

  async function upsertAttendance(payload) {
    const index = state.attendances.findIndex(
      (record) => Number(record.employeeId) === Number(payload.employeeId) && record.date === payload.date
    );
    if (index >= 0) {
      state.attendances[index] = { ...state.attendances[index], ...payload };
    } else {
      state.attendances.push({ id: nextId(state.attendances), ...payload });
    }

    const client = apiClient();
    if (mode === 'kiosk' && client) {
      const result = await client.kioskAttendance(payload);
      if (result.record) {
        state.attendances = state.attendances.filter(
          (record) => !(
            Number(record.employeeId) === Number(result.record.employeeId) &&
            (record.date === payload.date || record.date === result.record.date)
          )
        );
        state.attendances.push(result.record);
      }
    } else {
      await save();
    }
    return payload;
  }

  async function removeAttendance(id) {
    state.attendances = state.attendances.filter((record) => Number(record.id) !== Number(id));
    await save();
  }

  async function removeEmployee(id) {
    state.employees = state.employees.filter((employee) => Number(employee.id) !== Number(id));
    state.attendances = state.attendances.filter((record) => Number(record.employeeId) !== Number(id));
    state.leaves = state.leaves.filter((leave) => Number(leave.employeeId) !== Number(id));
    await save();
  }

  async function setFace(id, descriptors, photos) {
    const employee = employeeById(id);
    if (!employee) return;
    employee.descriptors = descriptors;
    employee.samplePhotos = photos.slice(0, 6);
    employee.sampleCount = descriptors.length;
    if (photos.length) employee.photo = photos[0];
    await save();
  }

  async function resetFace(id) {
    const employee = employeeById(id);
    if (!employee) return;
    employee.descriptors = [];
    employee.samplePhotos = [];
    employee.sampleCount = 0;
    employee.photo = null;
    await save();
  }

  function exportJSON() {
    return JSON.stringify(state, null, 2);
  }

  async function importJSON(text) {
    const parsed = JSON.parse(text);
    if (!parsed || !Array.isArray(parsed.employees) || !Array.isArray(parsed.attendances)) {
      throw new Error('Berkas bukan backup FacePresence yang valid.');
    }
    state = normalize(parsed);
    await save();
  }

  async function resetDemo() {
    state = seedState();
    state.meta = { ...(state.meta || {}), seeded: true };
    if (mode === 'admin') delete state.admin.password;
    await save();
  }

  function storageSize() {
    try {
      return new Blob([JSON.stringify(state)]).size;
    } catch (error) {
      return JSON.stringify(state).length;
    }
  }

  window.FP = window.FP || {};
  window.FP.util = {
    KEY,
    DAY_SHORT,
    DAY_LONG,
    MONTH_SHORT,
    MONTH_LONG,
    pad,
    todayISO,
    parseISO,
    addDays,
    fmtDate,
    fmtDateLong,
    weekdayIndex,
    isWorkday,
    minutes,
    hhmm,
    nowHM,
    isLate,
    duration,
    fmtDuration,
    monthDays,
    workdaysInMonth,
    workdaysBetween,
    initials,
  };
  window.FP.data = {
    get state() {
      return state;
    },
    get storageMode() {
      return mode === 'local' ? 'local' : 'mysql';
    },
    get mode() {
      return mode;
    },
    init,
    login,
    logout,
    changePassword,
    isAuthenticated: () => (mode === 'local' ? sessionStorage.getItem('fp.logged') === '1' : authenticated),
    reloadAdminState: loadAdminState,
    save,
    nextId,
    employeeById,
    attendanceFor,
    upsertAttendance,
    removeAttendance,
    removeEmployee,
    setFace,
    resetFace,
    exportJSON,
    importJSON,
    resetDemo,
    storageSize,
  };
})();
