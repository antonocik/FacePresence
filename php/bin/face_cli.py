#!/usr/bin/env python3
"""CLI jembatan PHP -> OpenCV (Haar Cascade + LBPH).

Membaca satu objek JSON dari stdin dan menulis satu objek JSON ke stdout.
"""

from __future__ import annotations

import json
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

from face_engine import FaceEngine  # noqa: E402


def build_engine(data_dir: Path) -> FaceEngine:
    return FaceEngine(data_dir / "faces", data_dir / "photos", data_dir / "model.yml")


def main() -> None:
    try:
        payload = json.load(sys.stdin)
        data_dir = Path(payload.get("data_dir") or "storage").resolve()
        engine = build_engine(data_dir)
        cmd = payload.get("cmd")

        if cmd == "status":
            labels = engine.labels_with_samples()
            result = {
                "ok": True,
                "trained": engine.trained,
                "employees": len(labels),
                "samples": sum(engine.sample_count(label) for label in labels),
            }
        elif cmd == "train":
            result = {"ok": True, **engine.train()}
        elif cmd == "enroll":
            label = int(payload["label"])
            images = [str(item) for item in payload.get("images", [])]
            result = {"ok": True, **engine.enroll(label, images)}
        elif cmd == "recognize":
            result = engine.recognize(
                str(payload.get("image") or ""),
                threshold=float(payload.get("threshold", 60)),
                require_single=bool(payload.get("single", True)),
            )
        elif cmd == "remove":
            engine.remove_label(int(payload["label"]))
            result = {"ok": True}
        else:
            result = {"ok": False, "error": "unknown_command", "message": f"Perintah tidak dikenal: {cmd}"}
    except Exception as exc:  # noqa: BLE001
        result = {"ok": False, "error": "engine_failed", "message": str(exc)}

    json.dump(result, sys.stdout)
    sys.stdout.flush()


if __name__ == "__main__":
    main()
