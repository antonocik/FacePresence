/* Kiosk absensi dengan pengenalan wajah */
(function () {
  "use strict";

  const video = document.getElementById("kioskVideo");
  const camState = document.getElementById("camState");
  const camStateText = document.getElementById("camStateText");
  const panel = document.getElementById("kioskPanel");
  const idleState = document.getElementById("idleState");
  const resultState = document.getElementById("resultState");
  const clockEl = document.getElementById("kioskTime");
  const dateEl = document.getElementById("kioskDate");
  const statPresent = document.getElementById("statPresent");
  const statTotal = document.getElementById("statTotal");
  const soundBtn = document.getElementById("soundBtn");
  const soundLabel = document.getElementById("soundLabel");
  const restartBtn = document.getElementById("restartBtn");

  const camera = new window.FaceCamera(video);
  const ACTION_LABEL = {
    check_in: "Absen masuk",
    check_out: "Absen pulang",
    on_leave: "Sedang izin",
    too_soon: "Baru saja absen",
    already_done: "Absensi lengkap",
  };

  let soundOn = true;
  let busy = false;
  let pausedUntil = 0;
  let lastWarningAt = 0;
  let scanning = true;

  /* ------------------------------------------------------------ clock */
  const timezone = clockEl.dataset.timezone || undefined;
  const timeOptions = { hour12: false };
  const dateOptions = { weekday: "long", day: "numeric", month: "long", year: "numeric" };
  if (timezone) {
    timeOptions.timeZone = timezone;
    dateOptions.timeZone = timezone;
  }

  function tickClock() {
    const now = new Date();
    clockEl.textContent = now.toLocaleTimeString("id-ID", timeOptions);
    dateEl.textContent = now.toLocaleDateString("id-ID", dateOptions);
  }
  tickClock();
  setInterval(tickClock, 1000);

  /* ------------------------------------------------------------ speech */
  function speak(text) {
    if (!soundOn || !("speechSynthesis" in window)) return;
    try {
      const utterance = new SpeechSynthesisUtterance(text);
      utterance.lang = "id-ID";
      utterance.rate = 1;
      window.speechSynthesis.cancel();
      window.speechSynthesis.speak(utterance);
    } catch (error) {
      /* abaikan */
    }
  }

  function setCamState(text, offline) {
    camStateText.textContent = text;
    camState.classList.toggle("offline", !!offline);
  }

  function resetPanel() {
    panel.classList.remove("show-result");
    resultState.classList.remove("show");
    idleState.hidden = false;
  }

  function showResult(data) {
    const employee = data.employee;
    document.getElementById("rInitials").textContent = employee.initials || "--";
    const photo = document.getElementById("rPhoto");
    photo.style.display = "block";
    photo.src = employee.photo_url + "?t=" + Date.now();
    document.getElementById("rName").textContent = employee.name;
    document.getElementById("rRole").textContent =
      [employee.position, employee.department].filter(Boolean).join(" · ") || employee.code;
    document.getElementById("rStatus").textContent = data.status_label || "-";
    document.getElementById("rTime").textContent = data.time || "-";
    document.getElementById("rIn").textContent = data.check_in || "-";
    document.getElementById("rOut").textContent = data.check_out || "-";

    const note = document.getElementById("rNote");
    note.textContent = data.message || "";
    note.className = "result-note";
    if (data.status === "terlambat" || data.action === "too_soon" || data.action === "already_done") {
      note.classList.add("warn");
    }
    idleState.hidden = true;
    panel.classList.add("show-result");
    resultState.classList.add("show");
  }

  /* ------------------------------------------------------------ stats */
  async function refreshStatus() {
    try {
      const response = await fetch("/api/kiosk/status");
      if (!response.ok) return;
      const data = await response.json();
      if (typeof data.present_today === "number") statPresent.textContent = data.present_today;
      if (typeof data.total_active === "number") statTotal.textContent = data.total_active;
    } catch (error) {
      /* offline sementara */
    }
  }

  /* ------------------------------------------------------------ camera */
  async function startCamera() {
    setCamState("Mengaktifkan kamera...");
    try {
      await camera.start("user");
      setCamState("Kamera aktif — silakan hadapkan wajah");
    } catch (error) {
      setCamState("Kamera tidak dapat diakses: " + error.message, true);
      idleState.querySelector("p").textContent =
        "Izin kamera diperlukan. Pastikan halaman diakses via HTTPS/localhost dan izin kamera diizinkan pada browser.";
    }
  }

  /* ------------------------------------------------------------ scan */
  async function scanOnce() {
    if (busy || !scanning || !camera.ready) return;
    if (Date.now() < pausedUntil) return;
    busy = true;
    try {
      const image = camera.capture(640);
      if (!image) return;
      const response = await fetch("/api/kiosk/recognize", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ image: image }),
      });
      if (!response.ok) throw new Error("HTTP " + response.status);
      const data = await response.json();

      if (data.ok) {
        showResult(data);
        setCamState("Wajah dikenali — terima kasih");
        window.faceBeep(920, 0.16);
        speak(
          (data.employee.name.split(" ")[0] || "Terima kasih") +
            ", " +
            (ACTION_LABEL[data.action] || "absensi") +
            " pukul " +
            data.time
        );
        pausedUntil = Date.now() + 6500;
        setTimeout(resetPanel, 6500);
        refreshStatus();
        return;
      }

      const now = Date.now();
      if (data.error === "unknown" || data.error === "multiple_faces" || data.error === "inactive") {
        if (now - lastWarningAt > 3500) {
          lastWarningAt = now;
          setCamState(data.message, true);
          window.faceBeep(220, 0.22);
          pausedUntil = now + 2500;
          setTimeout(() => setCamState("Kamera aktif — silakan hadapkan wajah"), 3200);
        }
      } else if (data.error === "no_face") {
        setCamState("Menunggu wajah di depan kamera...");
      } else if (data.error === "model_empty") {
        setCamState(data.message, true);
      }
    } catch (error) {
      setCamState("Koneksi ke server terputus, mencoba lagi...", true);
    } finally {
      busy = false;
    }
  }

  /* ------------------------------------------------------------ events */
  soundBtn.addEventListener("click", () => {
    soundOn = !soundOn;
    soundLabel.textContent = soundOn ? "Suara Aktif" : "Suara Mati";
    if (!soundOn && "speechSynthesis" in window) window.speechSynthesis.cancel();
    if (soundOn) window.faceBeep(720, 0.12);
  });

  restartBtn.addEventListener("click", () => {
    startCamera();
  });

  document.addEventListener("visibilitychange", () => {
    scanning = !document.hidden;
  });

  window.addEventListener("pagehide", () => camera.stop());

  startCamera();
  refreshStatus();
  setInterval(scanOnce, 2300);
  setInterval(refreshStatus, 45000);
})();
