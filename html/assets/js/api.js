(function () {
  'use strict';

  let csrf = '';
  let enabled = false;

  function endpoint(path) {
    return new URL(`api/${path}`, document.baseURI).toString();
  }

  async function request(path, options = {}) {
    const method = String(options.method || 'GET').toUpperCase();
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');
    if (options.body && typeof options.body === 'string') {
      headers.set('Content-Type', 'application/json');
    }
    if (csrf && method !== 'GET' && method !== 'HEAD') {
      headers.set('X-CSRF-Token', csrf);
    }

    let response;
    try {
      response = await fetch(endpoint(path), {
        ...options,
        method,
        headers,
        credentials: 'same-origin',
        cache: 'no-store',
      });
    } catch (error) {
      throw new Error('Tidak dapat terhubung ke server MySQL.');
    }

    const text = await response.text();
    let payload = {};
    try {
      payload = text ? JSON.parse(text) : {};
    } catch (error) {
      throw new Error('Respons server MySQL tidak valid.');
    }
    if (payload.csrf) csrf = String(payload.csrf);
    if (!response.ok || payload.ok === false) {
      const error = new Error(payload.message || 'Permintaan ke server MySQL gagal.');
      error.status = response.status;
      throw error;
    }
    return payload;
  }

  async function detect() {
    try {
      const health = await request('health');
      enabled = health.database === 'mysql';
    } catch (error) {
      enabled = false;
    }
    return enabled;
  }

  window.FP = window.FP || {};
  window.FP.api = {
    get enabled() {
      return enabled;
    },
    get csrf() {
      return csrf;
    },
    detect,
    session: () => request('session'),
    login: (username, password) => request('login', {
      method: 'POST',
      body: JSON.stringify({ username, password }),
    }),
    logout: () => request('logout', { method: 'POST' }),
    loadState: () => request('state'),
    saveState: (state) => request('state', {
      method: 'POST',
      body: JSON.stringify(state),
    }),
    kioskState: () => request('kiosk/state'),
    kioskAttendance: (payload) => request('kiosk/attendance', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
    changePassword: (current, next) => request('password', {
      method: 'POST',
      body: JSON.stringify({ current, next }),
    }),
  };
})();
