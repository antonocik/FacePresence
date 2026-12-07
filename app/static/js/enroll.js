/* Pendaftaran wajah karyawan */
(function () {
  "use strict";
  const panel = document.getElementById("enrollPanel");
  if (!panel) return;

  const employeeId = panel.dataset.employeeId;
  const video = document.getElementById("enrollVideo");
  const placeholder = document.getElementById("cameraPlaceholder");
  const overlay = document.getElementById("cameraOverlay");
  const startBtn = document.getElementById("startCameraBtn");
  const captureBtn = document.getElementById("captureBtn");
  const fileInput = document.getElementById("fileInput");
  const progress = document.getElementById("captureProgress");
  const message = document.getElementById("enrollMessage");
  const camera = new window.FaceCamera(video);
  const SAMPLES = 5;

  function setMessage(text, type) {
    message.hidden = false;
    message.className = "alert alert-" + (type || "info");
    message.textContent = text;
  }

  function resetProgress() {
    progress.querySelectorAll("i").forEach((item) => item.classList.remove("done"));
  }

  function markProgress(count) {
    Array.from(progress.children).forEach((item, index) => {
      item.classList.toggle("done", index < count);
    });
  }

  function readFile(file) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(reader.result);
      reader.onerror = reject;
      reader.readAsDataURL(file);
    });
  }

  async function startCamera() {
    startBtn.disabled = true;
    try {
      await camera.start("user");
      video.hidden = false;
      placeholder.hidden = true;
      overlay.hidden = false;
      captureBtn.disabled = false;
      startBtn.textContent = "Kamera Aktif";
      setMessage("Kamera siap. Posisikan wajah di dalam panduan, lalu ambil sampel.", "info");
    } catch (error) {
      startBtn.disabled = false;
      setMessage(
        "Gagal mengakses kamera: " + error.message + " Anda masih bisa memakai opsi Unggah Foto.",
        "danger"
      );
    }
  }

  async function submitImages(images) {
    if (!images.length) {
      setMessage("Tidak ada gambar untuk diproses.", "danger");
      return;
    }
    captureBtn.disabled = true;
    setMessage("Memproses " + images.length + " gambar...", "info");
    try {
      const response = await fetch("/employees/" + employeeId + "/face", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ images: images }),
      });
      const data = await response.json();
      if (response.ok && data.ok) {
        setMessage(data.message + " Memuat ulang halaman...", "success");
        if (window.faceBeep) window.faceBeep(920, 0.18);
        setTimeout(() => window.location.reload(), 1300);
      } else {
        setMessage(data.message || "Pendaftaran wajah gagal.", "danger");
        captureBtn.disabled = !camera.ready;
      }
    } catch (error) {
      setMessage("Terjadi kesalahan jaringan: " + error.message, "danger");
      captureBtn.disabled = !camera.ready;
    }
  }

  captureBtn.addEventListener("click", async () => {
    if (!camera.ready) return;
    resetProgress();
    const images = [];
    for (let index = 0; index < SAMPLES; index += 1) {
      const shot = camera.capture(720);
      if (shot) images.push(shot);
      markProgress(index + 1);
      await new Promise((resolve) => setTimeout(resolve, 420));
    }
    await submitImages(images);
  });

  fileInput.addEventListener("change", async () => {
    const files = Array.from(fileInput.files || []).slice(0, 8);
    if (!files.length) return;
    try {
      const images = [];
      for (const file of files) images.push(await readFile(file));
      resetProgress();
      markProgress(Math.min(files.length, SAMPLES));
      await submitImages(images);
    } catch (error) {
      setMessage("Gagal membaca berkas: " + error.message, "danger");
    }
  });

  startBtn.addEventListener("click", () => {
    if (!camera.ready) startCamera();
  });

  window.addEventListener("pagehide", () => camera.stop());
})();
