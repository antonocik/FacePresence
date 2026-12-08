(function () {
  'use strict';

  const { util, data, face } = window.FP;
  const ui = window.FP.ui;

  function view() {
    const settings = data.state.settings;
    return `
      <div class="kiosk">
        <header class="kiosk-header">
          <div class="kiosk-brand">
            <div class="brand-logo">${ui.icon('camera', 22)}</div>
            <div>
              <div class="brand-name">${ui.esc(settings.company_name)}</div>
              <div class="brand-sub">FacePresence · Kiosk Absensi</div>
            </div>
          </div>

          <div class="kiosk-stats">
            <div class="kiosk-stat"><b id="statPresent">0</b><span>Hadir</span></div>
            <div class="kiosk-stat"><b id="statTotal">0</b><span>Karyawan</span></div>
          </div>

          <div class="kiosk-clock">
            <div class="time" id="kioskTime">--:--:--</div>
            <div class="date" id="kioskDate">&nbsp;</div>
          </div>
        </header>

        <main class="kiosk-main">
          <div class="kiosk-stage">
            <video id="kioskVideo" autoplay playsinline muted></video>
            <div class="camera-overlay"><div class="face-guide"></div></div>
            <div class="scan-line"></div>
            <div class="kiosk-cam-state" id="camState">
              <span class="dot"></span><span id="camStateText">Mengaktifkan kamera...</span>
            </div>
          </div>

          <div class="kiosk-side">
            <div class="kiosk-panel" id="kioskPanel">
              <div id="idleState">
                <div class="kiosk-icon">${ui.icon('camera', 32)}</div>
                <h2>${ui.esc(settings.kiosk_message)}</h2>
                <p>Absensi masuk &amp; pulang tercatat otomatis. Pastikan wajah terlihat jelas, pencahayaan cukup, dan hanya satu orang di depan kamera.</p>
                <p style="margin-top:14px;font-size:12px">Kamera tidak tersedia? Gunakan tombol <strong>Unggah Foto</strong> di bawah.</p>
              </div>

              <div class="kiosk-result" id="resultState">
                <div class="result-person">
                  <div class="avatar"><span id="rInitials">--</span><img id="rPhoto" alt="" onerror="this.style.display='none'"></div>
                  <div>
                    <div class="result-name" id="rName">-</div>
                    <div class="result-role" id="rRole">-</div>
                  </div>
                </div>
                <div class="result-grid">
                  <div class="result-item"><span>Status</span><strong id="rStatus">-</strong></div>
                  <div class="result-item"><span>Jam</span><strong id="rTime">-</strong></div>
                  <div class="result-item"><span>Masuk</span><strong id="rIn">-</strong></div>
                  <div class="result-item"><span>Pulang</span><strong id="rOut">-</strong></div>
                </div>
                <div class="result-note" id="rNote">-</div>
              </div>
            </div>
          </div>
        </main>

        <footer class="kiosk-footer">
          <span>Pengenalan wajah diproses lokal di browser (face-api.js).</span>
          <div class="spacer"></div>
          <button class="kiosk-btn" id="uploadBtn" type="button">${ui.icon('upload', 15)} Unggah Foto</button>
          <input type="file" id="kioskFile" accept="image/*" hidden>
          <button class="kiosk-btn" id="soundBtn" type="button">${ui.icon('volume', 15)} <span id="soundLabel">Suara Aktif</span></button>
          <button class="kiosk-btn" id="restartBtn" type="button">${ui.icon('refresh', 15)} Mulai Ulang Kamera</button>
          <a class="kiosk-btn" href="#/login">${ui.icon('settings', 15)} Panel Admin</a>
        </footer>
      </div>`;
  }

  function init() {
    const video = document.getElementById('kioskVideo');
    const camState = document.getElementById('camState');
    const camStateText = document.getElementById('camStateText');
    const panel = document.getElementById('kioskPanel');
    const idleState = document.getElementById('idleState');
    const resultState = document.getElementById('resultState');
    const timeElement = document.getElementById('kioskTime');
    const dateElement = document.getElementById('kioskDate');
    const statPresent = document.getElementById('statPresent');
    const statTotal = document.getElementById('statTotal');
    const soundButton = document.getElementById('soundBtn');
    const soundLabel = document.getElementById('soundLabel');
    const restartButton = document.getElementById('restartBtn');
    const uploadButton = document.getElementById('uploadBtn');
    const fileInput = document.getElementById('kioskFile');

    let stream = null;
    let busy = false;
    let paused = false;
    let disposed = false;
    let misses = 0;
    let sound = localStorage.getItem('fp.sound') !== 'off';
    let loopTimer = null;
    let clockTimer = null;

    const settings = () => data.state.settings;

    function setCamState(text, offline = false) {
      camStateText.textContent = text;
      camState.classList.toggle('offline', offline);
    }

    function updateSoundButton() {
      soundLabel.textContent = sound ? 'Suara Aktif' : 'Suara Nonaktif';
    }
    updateSoundButton();

    function speak(text) {
      if (!sound || !('speechSynthesis' in window)) return;
      try {
        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'id-ID';
        utterance.rate = 0.95;
        window.speechSynthesis.speak(utterance);
      } catch (error) {
        console.warn(error);
      }
    }

    function tickClock() {
      try {
        const now = new Date();
        timeElement.textContent = new Intl.DateTimeFormat('id-ID', {
          timeZone: settings().timezone,
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit',
          hour12: false,
        }).format(now);
        dateElement.textContent = new Intl.DateTimeFormat('id-ID', {
          timeZone: settings().timezone,
          weekday: 'long',
          day: 'numeric',
          month: 'long',
          year: 'numeric',
        }).format(now);
      } catch (error) {
        timeElement.textContent = new Date().toLocaleTimeString('id-ID', { hour12: false });
        dateElement.textContent = new Date().toLocaleDateString('id-ID');
      }
    }

    function updateStats() {
      const today = util.todayISO();
      const present = new Set(
        data.state.attendances
          .filter((record) => record.date === today && record.checkIn && ['hadir', 'terlambat'].includes(record.status))
          .map((record) => record.employeeId)
      );
      statPresent.textContent = String(present.size);
      statTotal.textContent = String(data.state.employees.filter((employee) => employee.active).length);
    }

    function resetPanel() {
      panel.classList.remove('show-result');
      resultState.classList.remove('show');
      idleState.style.display = '';
    }

    function showResult(employee, status, note, record, noteClass = '') {
      idleState.style.display = 'none';
      panel.classList.add('show-result');
      resultState.classList.add('show');

      document.getElementById('rInitials').textContent = util.initials(employee ? employee.name : '?');
      const photo = document.getElementById('rPhoto');
      if (employee && employee.photo) {
        photo.src = employee.photo;
        photo.style.display = '';
      } else {
        photo.removeAttribute('src');
        photo.style.display = 'none';
      }
      document.getElementById('rName').textContent = employee ? employee.name : 'Wajah tidak dikenali';
      document.getElementById('rRole').textContent = employee
        ? `${employee.position || 'Karyawan'} · ${employee.department || '-'}`
        : 'Coba lagi atau daftarkan wajah di panel admin';
      document.getElementById('rStatus').textContent = status;
      document.getElementById('rTime').textContent = util.nowHM();
      document.getElementById('rIn').textContent = record && record.checkIn ? record.checkIn : '-';
      document.getElementById('rOut').textContent = record && record.checkOut ? record.checkOut : '-';
      const noteElement = document.getElementById('rNote');
      noteElement.textContent = note;
      noteElement.className = `result-note ${noteClass}`;
    }

    function pauseAndReset(ms) {
      paused = true;
      setTimeout(() => {
        if (disposed) return;
        paused = false;
        resetPanel();
        setCamState(stream ? 'Kamera aktif — hadapkan wajah Anda' : 'Kamera tidak aktif');
      }, ms);
    }

    async function recordAttendance(employee, distance) {
      const today = util.todayISO();
      const now = util.nowHM();
      let record = data.attendanceFor(employee.id, today);
      const confidence = Math.max(0, Math.min(100, Math.round((1 - distance) * 100)));
      let status = '-';
      let note = '';
      let noteClass = '';
      let speech = '';

      if (!record) {
        const late = util.isLate(now, settings());
        record = await data.upsertAttendance({
          employeeId: employee.id,
          date: today,
          checkIn: now,
          checkOut: '',
          status: late ? 'terlambat' : 'hadir',
          method: 'face',
          confidence,
          note: '',
        });
        status = late ? 'Terlambat' : 'Hadir';
        note = late ? 'Absen masuk tercatat, namun melewati batas jam masuk.' : 'Absen masuk berhasil. Selamat bekerja!';
        noteClass = late ? 'warn' : '';
        speech = `${employee.name}, absen masuk tercatat${late ? ', terlambat' : ''}`;
      } else if (!record.checkOut && ['hadir', 'terlambat'].includes(record.status)) {
        record = await data.upsertAttendance({ ...record, checkOut: now, method: 'face', confidence });
        status = record.status === 'terlambat' ? 'Terlambat' : 'Hadir';
        note = 'Absen pulang berhasil. Terima kasih!';
        speech = `${employee.name}, absen pulang tercatat`;
      } else if (record.checkIn && record.checkOut) {
        status = record.status === 'terlambat' ? 'Terlambat' : 'Hadir';
        note = 'Absensi hari ini sudah lengkap (masuk & pulang).';
        noteClass = 'warn';
        speech = `${employee.name}, absensi hari ini sudah lengkap`;
      } else {
        status = record.status.charAt(0).toUpperCase() + record.status.slice(1);
        note = `Status hari ini: ${status}. Hubungi admin bila perlu diubah.`;
        noteClass = 'warn';
        speech = `${employee.name}, status hari ini ${status}`;
      }

      showResult(employee, status, note, record, noteClass);
      speak(speech);
      updateStats();
      pauseAndReset(5200);
    }

    function showUnknown() {
      showResult(null, 'Tidak dikenali', 'Wajah belum terdaftar atau tingkat kemiripan di bawah ambang.', null, 'err');
      speak('Wajah tidak dikenali');
      pauseAndReset(3600);
    }

    async function handleDescriptor(descriptor) {
      const active = data.state.employees.filter(
        (employee) => employee.active && employee.descriptors && employee.descriptors.length
      );
      if (!active.length) {
        setCamState('Belum ada karyawan dengan wajah terdaftar');
        return;
      }
      const match = face.bestMatch(descriptor, active);
      if (match && match.distance <= Number(settings().face_threshold || 0.5)) {
        try {
          await recordAttendance(match.employee, match.distance);
        } catch (error) {
          showResult(null, 'Gagal menyimpan', error.message || 'Absensi tidak dapat disimpan ke MySQL.', null, 'err');
          speak('Gagal menyimpan absensi');
          pauseAndReset(4200);
        }
      } else {
        showUnknown();
      }
    }

    async function tick() {
      if (disposed || busy || paused || !stream) return;
      if (!video.videoWidth) return;
      busy = true;
      try {
        const detection = await face.detect(video, { robust: misses >= 3 });
        if (detection) {
          misses = 0;
          setCamState('Wajah terdeteksi — memproses...');
          await handleDescriptor(Array.from(detection.descriptor));
        } else {
          misses = Math.min(misses + 1, 4);
          setCamState('Wajah tidak terdeteksi');
        }
      } catch (error) {
        setCamState(error.message, true);
      } finally {
        busy = false;
      }
    }

    async function startCamera() {
      try {
        setCamState('Meminta izin kamera...');
        stream = await face.startCamera(video);
        if (disposed) {
          face.stopCamera(video);
          stream = null;
          return;
        }
        setCamState('Kamera aktif — hadapkan wajah Anda');
        updateStats();
      } catch (error) {
        stream = null;
        setCamState('Kamera tidak dapat diakses: ' + error.message, true);
      }
    }

    async function bootstrap() {
      tickClock();
      clockTimer = setInterval(tickClock, 1000);
      updateStats();

      setCamState('Memuat model wajah...');
      try {
        await face.load();
        if (disposed) return;
        setCamState('Model wajah siap');
      } catch (error) {
        setCamState(error.message, true);
        return;
      }

      await startCamera();
      if (disposed) return;
      loopTimer = setInterval(tick, 1400);
    }

    soundButton.addEventListener('click', () => {
      sound = !sound;
      localStorage.setItem('fp.sound', sound ? 'on' : 'off');
      updateSoundButton();
      if (!sound && 'speechSynthesis' in window) window.speechSynthesis.cancel();
    });

    restartButton.addEventListener('click', async () => {
      paused = true;
      face.stopCamera(video);
      stream = null;
      await startCamera();
      paused = false;
    });

    uploadButton.addEventListener('click', () => fileInput.click());

    fileInput.addEventListener('change', async () => {
      const file = fileInput.files[0];
      if (!file) return;
      try {
        setCamState('Memproses foto...');
        await face.load();
        const dataUrl = await face.fileToDataURL(file);
        const image = await face.loadImage(dataUrl);
        const detection = await face.detect(image, { robust: true });
        if (!detection) {
          showResult(null, 'Tidak dikenali', 'Tidak ada wajah yang terdeteksi pada foto.', null, 'err');
          speak('Wajah tidak terdeteksi');
          pauseAndReset(3600);
        } else {
          await handleDescriptor(Array.from(detection.descriptor));
        }
        setCamState(stream ? 'Kamera aktif — hadapkan wajah Anda' : 'Kamera tidak aktif');
      } catch (error) {
        showResult(null, 'Gagal', error.message, null, 'err');
      } finally {
        fileInput.value = '';
      }
    });

    window.FP.ui.kioskCleanup = () => {
      disposed = true;
      clearInterval(loopTimer);
      clearInterval(clockTimer);
      face.stopCamera(video);
      if ('speechSynthesis' in window) window.speechSynthesis.cancel();
    };

    bootstrap();
  }

  window.FP.views.kiosk = view;
  window.FP.init.kiosk = init;
})();
