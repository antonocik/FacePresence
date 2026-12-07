(function () {
  'use strict';

  const MODEL_URL = 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@0.22.2/weights';
  const FAST_INPUT_SIZE = 320;
  let ready = false;
  let loading = null;

  function api() {
    if (!window.faceapi) {
      throw new Error('face-api.js belum termuat. Periksa koneksi internet lalu muat ulang halaman.');
    }
    return window.faceapi;
  }

  async function load() {
    if (ready) return true;
    if (loading) return loading;

    const faceapi = api();
    loading = (async () => {
      await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
      await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
      await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
      ready = true;
      return true;
    })();

    try {
      return await loading;
    } catch (error) {
      loading = null;
      throw new Error('Model wajah gagal dimuat. Pastikan internet aktif: ' + error.message);
    }
  }

  let lastError = null;

  function options(inputSize, scoreThreshold) {
    return new (api().TinyFaceDetectorOptions)({ inputSize, scoreThreshold });
  }

  async function detectOnce(input, inputSize, scoreThreshold) {
    return api()
      .detectSingleFace(input, options(inputSize, scoreThreshold))
      .withFaceLandmarks()
      .withFaceDescriptor();
  }

  async function detect(input, { robust = false } = {}) {
    await load();
    lastError = null;
    if (!input) return null;
    if (input.tagName === 'VIDEO' && (input.readyState < 2 || !input.videoWidth)) return null;

    // Mode cepat hanya satu pass 320px. Mode robust menambah satu pass 416px
    // untuk foto unggahan atau wajah yang agak jauh.
    const scales = robust
      ? [{ inputSize: 320, scoreThreshold: 0.4 }, { inputSize: 416, scoreThreshold: 0.3 }]
      : [{ inputSize: FAST_INPUT_SIZE, scoreThreshold: 0.4 }];
    let completed = false;

    for (const scale of scales) {
      try {
        const detection = await detectOnce(input, scale.inputSize, scale.scoreThreshold);
        completed = true;
        if (detection) return detection;
      } catch (error) {
        lastError = error;
        console.warn(`Deteksi wajah gagal pada inputSize ${scale.inputSize}`, error);
      }
    }

    if (!completed && lastError) throw lastError;
    return null;
  }

  function waitForVideo(video, timeout = 4000) {
    if (!video) return Promise.reject(new Error('Elemen video tidak ditemukan.'));
    if (video.readyState >= 2 && video.videoWidth) return Promise.resolve();

    return new Promise((resolve, reject) => {
      let timer;
      const cleanup = () => {
        clearTimeout(timer);
        video.removeEventListener('loadedmetadata', check);
        video.removeEventListener('canplay', check);
      };
      const check = () => {
        if (video.readyState >= 2 && video.videoWidth) {
          cleanup();
          resolve();
        }
      };
      timer = setTimeout(() => {
        cleanup();
        reject(new Error('Kamera belum siap. Coba mulai ulang kamera.'));
      }, timeout);
      video.addEventListener('loadedmetadata', check);
      video.addEventListener('canplay', check);
      check();
    });
  }

  function distance(a, b) {
    if (!Array.isArray(a) || !Array.isArray(b) || a.length !== b.length) return Infinity;
    let sum = 0;
    for (let index = 0; index < a.length; index += 1) {
      const diff = a[index] - b[index];
      sum += diff * diff;
    }
    return Math.sqrt(sum);
  }

  function bestMatch(descriptor, employees) {
    let best = null;
    for (const employee of employees) {
      if (!employee.descriptors || !employee.descriptors.length) continue;
      for (const sample of employee.descriptors) {
        const value = distance(descriptor, sample);
        if (!best || value < best.distance) best = { employee, distance: value };
      }
    }
    return best;
  }

  async function startCamera(video) {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      throw new Error('Browser tidak mendukung akses kamera. Gunakan Chrome/Edge versi terbaru atau unggah foto.');
    }
    const stream = await navigator.mediaDevices.getUserMedia({
      audio: false,
      video: {
        facingMode: 'user',
        width: { ideal: 640 },
        height: { ideal: 480 },
        frameRate: { ideal: 24, max: 30 },
      },
    });
    video.srcObject = stream;
    video.muted = true;
    video.playsInline = true;
    try {
      await video.play();
      await waitForVideo(video);
    } catch (error) {
      stream.getTracks().forEach((track) => track.stop());
      video.srcObject = null;
      throw error;
    }
    return stream;
  }

  function stopCamera(video) {
    if (!video) return;
    const stream = video.srcObject;
    if (stream && stream.getTracks) stream.getTracks().forEach((track) => track.stop());
    video.srcObject = null;
  }

  function capturePhoto(video, size = 256) {
    const width = video.videoWidth || 640;
    const height = video.videoHeight || 480;
    const side = Math.min(width, height);
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const context = canvas.getContext('2d');
    context.translate(size, 0);
    context.scale(-1, 1);
    context.drawImage(video, (width - side) / 2, (height - side) / 2, side, side, 0, 0, size, size);
    return canvas.toDataURL('image/jpeg', 0.7);
  }

  function resizeImage(image, size = 256) {
    const width = image.naturalWidth || image.width;
    const height = image.naturalHeight || image.height;
    const side = Math.min(width, height);
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const context = canvas.getContext('2d');
    context.drawImage(image, (width - side) / 2, (height - side) / 2, side, side, 0, 0, size, size);
    return canvas.toDataURL('image/jpeg', 0.7);
  }

  function loadImage(source) {
    return new Promise((resolve, reject) => {
      const image = new Image();
      image.onload = () => resolve(image);
      image.onerror = () => reject(new Error('Gambar tidak dapat dibaca.'));
      image.src = source;
    });
  }

  function fileToDataURL(file) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(reader.result);
      reader.onerror = () => reject(new Error('Gagal membaca berkas.'));
      reader.readAsDataURL(file);
    });
  }

  window.FP = window.FP || {};
  window.FP.face = {
    MODEL_URL,
    load,
    isReady: () => ready,
    detect,
    waitForVideo,
    distance,
    bestMatch,
    startCamera,
    stopCamera,
    capturePhoto,
    resizeImage,
    loadImage,
    fileToDataURL,
  };
})();
