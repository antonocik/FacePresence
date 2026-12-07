"""Mesin pengenalan wajah berbasis OpenCV (Haar Cascade + LBPH).

Semua gambar disimpan sebagai sampel grayscale 200x200 di ``data/faces/<label>/``.
Model LBPH dilatih ulang setiap kali ada perubahan sampel sehingga tidak
memerlukan layanan eksternal maupun koneksi internet.
"""

from __future__ import annotations

import base64
import binascii
import shutil
import threading
from pathlib import Path

import cv2
import numpy as np

FACE_SIZE = 200
MAX_SAMPLES_PER_EMPLOYEE = 8
MIN_FACE_PIXELS = 70


class FaceEngine:
    def __init__(self, faces_dir: Path, photos_dir: Path, model_path: Path):
        self.faces_dir = Path(faces_dir)
        self.photos_dir = Path(photos_dir)
        self.model_path = Path(model_path)
        self.faces_dir.mkdir(parents=True, exist_ok=True)
        self.photos_dir.mkdir(parents=True, exist_ok=True)

        cascade_path = Path(cv2.data.haarcascades) / "haarcascade_frontalface_default.xml"
        self.detector = cv2.CascadeClassifier(str(cascade_path))
        self._lock = threading.RLock()
        self._recognizer = self._new_recognizer()
        self._trained = False
        self._load_model()

    # ------------------------------------------------------------------ model
    @staticmethod
    def _new_recognizer():
        return cv2.face.LBPHFaceRecognizer_create(radius=1, neighbors=8, grid_x=8, grid_y=8)

    def _load_model(self) -> None:
        if not self.model_path.exists():
            return
        try:
            self._recognizer.read(str(self.model_path))
            self._trained = True
        except cv2.error:
            self._trained = False

    @property
    def trained(self) -> bool:
        return self._trained

    # --------------------------------------------------------------- decoding
    @staticmethod
    def decode_image(data: str) -> np.ndarray | None:
        """Ubah data URL / base64 menjadi gambar BGR."""
        if not data:
            return None
        if "," in data and data.strip().startswith("data:"):
            data = data.split(",", 1)[1]
        try:
            raw = base64.b64decode(data, validate=False)
        except (binascii.Error, ValueError):
            return None
        array = np.frombuffer(raw, dtype=np.uint8)
        if array.size == 0:
            return None
        return cv2.imdecode(array, cv2.IMREAD_COLOR)

    # -------------------------------------------------------------- detection
    def _detect(self, gray: np.ndarray) -> list[tuple[int, int, int, int]]:
        faces = self.detector.detectMultiScale(
            gray, scaleFactor=1.12, minNeighbors=5, minSize=(MIN_FACE_PIXELS, MIN_FACE_PIXELS)
        )
        boxes = [tuple(int(v) for v in box) for box in faces]
        boxes.sort(key=lambda b: b[2] * b[3], reverse=True)
        return boxes

    @staticmethod
    def _prepare_frame(image: np.ndarray) -> tuple[np.ndarray, float]:
        height, width = image.shape[:2]
        scale = 1.0
        if max(width, height) > 900:
            scale = 900 / max(width, height)
            image = cv2.resize(image, (int(width * scale), int(height * scale)), interpolation=cv2.INTER_AREA)
        gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
        gray = cv2.equalizeHist(gray)
        return gray, scale

    @staticmethod
    def _normalize_face(gray: np.ndarray, box: tuple[int, int, int, int]) -> np.ndarray:
        x, y, w, h = box
        pad = int(0.12 * w)
        x0, y0 = max(0, x - pad), max(0, y - pad)
        x1, y1 = min(gray.shape[1], x + w + pad), min(gray.shape[0], y + h + pad)
        face = gray[y0:y1, x0:x1]
        face = cv2.resize(face, (FACE_SIZE, FACE_SIZE), interpolation=cv2.INTER_AREA)
        return cv2.equalizeHist(face)

    # ------------------------------------------------------------- enrollment
    def _label_dir(self, label: int) -> Path:
        return self.faces_dir / str(int(label))

    def sample_count(self, label: int) -> int:
        folder = self._label_dir(label)
        return len(list(folder.glob("*.png"))) if folder.exists() else 0

    def labels_with_samples(self) -> set[int]:
        labels: set[int] = set()
        for folder in self.faces_dir.iterdir():
            if folder.is_dir() and folder.name.isdigit() and any(folder.glob("*.png")):
                labels.add(int(folder.name))
        return labels

    def enroll(self, label: int, images: list[str]) -> dict:
        """Simpan sampel wajah dan latih ulang model. Return statistik."""
        saved = 0
        rejected = 0
        with self._lock:
            folder = self._label_dir(label)
            folder.mkdir(parents=True, exist_ok=True)
            existing = sorted(folder.glob("*.png"))
            next_index = len(existing)

            for data in images:
                image = self.decode_image(data)
                if image is None:
                    rejected += 1
                    continue
                gray, _ = self._prepare_frame(image)
                boxes = self._detect(gray)
                if not boxes:
                    rejected += 1
                    continue
                face = self._normalize_face(gray, boxes[0])
                cv2.imwrite(str(folder / f"sample_{next_index:04d}.png"), face)
                next_index += 1
                saved += 1
                if saved == 1:
                    self._save_photo(label, image, boxes[0])

            samples = sorted(folder.glob("*.png"))
            for extra in samples[:-MAX_SAMPLES_PER_EMPLOYEE] if len(samples) > MAX_SAMPLES_PER_EMPLOYEE else []:
                extra.unlink(missing_ok=True)

            total = self.train()
        return {"saved": saved, "rejected": rejected, "total_samples": total["samples"], "employees": total["employees"]}

    def _save_photo(self, label: int, image: np.ndarray, box: tuple[int, int, int, int]) -> None:
        x, y, w, h = box
        height, width = image.shape[:2]
        scale = 1.0
        if max(width, height) > 900:
            scale = 900 / max(width, height)
            image = cv2.resize(image, (int(width * scale), int(height * scale)), interpolation=cv2.INTER_AREA)
        pad = int(0.25 * w)
        x0, y0 = max(0, x - pad), max(0, y - pad)
        x1, y1 = min(image.shape[1], x + w + pad), min(image.shape[0], y + h + pad)
        crop = image[y0:y1, x0:x1]
        if crop.size:
            crop = cv2.resize(crop, (320, 320), interpolation=cv2.INTER_AREA)
            cv2.imwrite(str(self.photos_dir / f"{int(label)}.jpg"), crop, [cv2.IMWRITE_JPEG_QUALITY, 90])

    def train(self) -> dict:
        images: list[np.ndarray] = []
        labels: list[int] = []
        employees = 0
        for folder in sorted(self.faces_dir.iterdir()):
            if not folder.is_dir() or not folder.name.isdigit():
                continue
            files = sorted(folder.glob("*.png"))
            if not files:
                continue
            employees += 1
            for file in files:
                image = cv2.imread(str(file), cv2.IMREAD_GRAYSCALE)
                if image is None:
                    continue
                if image.shape[:2] != (FACE_SIZE, FACE_SIZE):
                    image = cv2.resize(image, (FACE_SIZE, FACE_SIZE))
                images.append(image)
                labels.append(int(folder.name))

        with self._lock:
            if not images:
                self._trained = False
                self.model_path.unlink(missing_ok=True)
                return {"samples": 0, "employees": 0}
            recognizer = self._new_recognizer()
            recognizer.train(images, np.array(labels, dtype=np.int32))
            recognizer.write(str(self.model_path))
            self._recognizer = recognizer
            self._trained = True
            return {"samples": len(images), "employees": employees}

    def remove_label(self, label: int) -> None:
        with self._lock:
            shutil.rmtree(self._label_dir(label), ignore_errors=True)
            (self.photos_dir / f"{int(label)}.jpg").unlink(missing_ok=True)
            self.train()

    # ------------------------------------------------------------ recognition
    def recognize(self, image_data: str, threshold: float = 60.0, require_single: bool = True) -> dict:
        image = self.decode_image(image_data)
        if image is None:
            return {"ok": False, "error": "invalid_image", "face_detected": False}

        gray, scale = self._prepare_frame(image)
        boxes = self._detect(gray)
        if not boxes:
            return {"ok": False, "error": "no_face", "face_detected": False}
        if require_single and len(boxes) > 1:
            return {"ok": False, "error": "multiple_faces", "face_detected": True, "face_count": len(boxes)}

        if not self._trained:
            return {"ok": False, "error": "model_empty", "face_detected": True, "face_count": len(boxes)}

        best_label: int | None = None
        best_distance = float("inf")
        with self._lock:
            for box in boxes:
                face = self._normalize_face(gray, box)
                try:
                    label, distance = self._recognizer.predict(face)
                except cv2.error:
                    continue
                if distance < best_distance:
                    best_distance = float(distance)
                    best_label = int(label)

        x, y, w, h = boxes[0]
        box = {
            "x": int(x / scale),
            "y": int(y / scale),
            "w": int(w / scale),
            "h": int(h / scale),
        }
        if best_label is None or best_distance > float(threshold):
            return {
                "ok": False,
                "error": "unknown",
                "face_detected": True,
                "face_count": len(boxes),
                "distance": round(best_distance, 2) if best_distance != float("inf") else None,
                "box": box,
            }
        return {
            "ok": True,
            "face_detected": True,
            "face_count": len(boxes),
            "label": best_label,
            "distance": round(best_distance, 2),
            "score": round(max(0.0, 100.0 - best_distance), 1),
            "box": box,
        }
