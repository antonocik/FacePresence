/* FacePresence — utilitas UI global */
(function () {
  "use strict";

  /* Sidebar (mobile) */
  const sidebar = document.getElementById("sidebar");
  const overlay = document.getElementById("sidebarOverlay");
  const toggle = document.getElementById("menuToggle");
  if (toggle && sidebar) {
    const close = () => {
      sidebar.classList.remove("open");
      if (overlay) overlay.classList.remove("show");
    };
    toggle.addEventListener("click", () => {
      sidebar.classList.toggle("open");
      if (overlay) overlay.classList.toggle("show", sidebar.classList.contains("open"));
    });
    if (overlay) overlay.addEventListener("click", close);
  }

  /* Jam topbar */
  const clock = document.getElementById("topbarClock");
  if (clock) {
    const options = { hour12: false };
    if (clock.dataset.timezone) options.timeZone = clock.dataset.timezone;
    const tick = () => {
      clock.textContent = new Date().toLocaleTimeString("id-ID", options);
    };
    tick();
    setInterval(tick, 1000);
  }

  /* Toast */
  document.querySelectorAll(".toast").forEach((toast) => {
    const remove = () => {
      toast.style.opacity = "0";
      toast.style.transform = "translateX(18px)";
      toast.style.transition = "opacity .25s, transform .25s";
      setTimeout(() => toast.remove(), 260);
    };
    const btn = toast.querySelector("button");
    if (btn) btn.addEventListener("click", remove);
    setTimeout(remove, 6000);
  });

  /* Dialog helpers */
  document.querySelectorAll("[data-dialog-open]").forEach((trigger) => {
    trigger.addEventListener("click", () => {
      const dialog = document.getElementById(trigger.getAttribute("data-dialog-open"));
      if (dialog && typeof dialog.showModal === "function") dialog.showModal();
    });
  });
  document.querySelectorAll("[data-dialog-close]").forEach((trigger) => {
    trigger.addEventListener("click", () => {
      const dialog = trigger.closest("dialog");
      if (dialog) dialog.close();
    });
  });
  document.querySelectorAll("dialog.modal").forEach((dialog) => {
    dialog.addEventListener("click", (event) => {
      if (event.target === dialog) dialog.close();
    });
  });

  /* Konfirmasi submit */
  document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (!window.confirm(form.getAttribute("data-confirm"))) event.preventDefault();
    });
  });

  /* Filter otomatis */
  document.querySelectorAll(".js-autosubmit").forEach((el) => {
    el.addEventListener("change", () => el.form && el.form.submit());
  });

  /* ---------------------------------------------------------- Camera */
  class FaceCamera {
    constructor(video) {
      this.video = video;
      this.stream = null;
      this.facingMode = "user";
    }

    get ready() {
      return !!(this.stream && this.video && this.video.videoWidth > 0);
    }

    async start(facingMode) {
      this.stop();
      this.facingMode = facingMode || this.facingMode;
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        throw new Error("Browser tidak mendukung akses kamera (getUserMedia).");
      }
      this.stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: this.facingMode, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false,
      });
      this.video.srcObject = this.stream;
      await this.video.play();
      return this.stream;
    }

    stop() {
      if (this.stream) {
        this.stream.getTracks().forEach((track) => track.stop());
        this.stream = null;
      }
      if (this.video) this.video.srcObject = null;
    }

    capture(maxWidth) {
      if (!this.ready) return null;
      const vw = this.video.videoWidth;
      const vh = this.video.videoHeight;
      const scale = maxWidth && vw > maxWidth ? maxWidth / vw : 1;
      const canvas = document.createElement("canvas");
      canvas.width = Math.round(vw * scale);
      canvas.height = Math.round(vh * scale);
      const ctx = canvas.getContext("2d");
      ctx.drawImage(this.video, 0, 0, canvas.width, canvas.height);
      return canvas.toDataURL("image/jpeg", 0.88);
    }
  }

  /* Beep singkat untuk feedback kiosk */
  function beep(frequency, duration) {
    try {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      const ctx = new Ctx();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = "sine";
      osc.frequency.value = frequency || 880;
      gain.gain.setValueAtTime(0.0001, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.18, ctx.currentTime + 0.02);
      gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + (duration || 0.16));
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + (duration || 0.16) + 0.02);
      setTimeout(() => ctx.close(), 500);
    } catch (err) {
      /* abaikan */
    }
  }

  window.FaceCamera = FaceCamera;
  window.faceBeep = beep;
})();
