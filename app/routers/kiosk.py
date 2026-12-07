"""Mode kiosk: pengenalan wajah dan pencatatan absensi otomatis."""

from __future__ import annotations

from fastapi import APIRouter, Depends, HTTPException, Request
from fastapi.responses import FileResponse, HTMLResponse
from pydantic import BaseModel
from sqlalchemy import func
from sqlalchemy.orm import Session

from ..attendance_service import STATUS_LABELS, mark_attendance
from ..db import PHOTOS_DIR, get_db
from ..models import Attendance, Employee
from ..settings_service import get_settings, now_local
from ..templating import render

router = APIRouter(tags=["kiosk"])

ERROR_MESSAGES = {
    "no_face": "Wajah tidak terdeteksi. Posisikan wajah di tengah kamera.",
    "multiple_faces": "Terdeteksi lebih dari satu wajah. Mohon absen satu per satu.",
    "unknown": "Wajah belum dikenali. Silakan hubungi admin untuk pendaftaran wajah.",
    "model_empty": "Belum ada data wajah yang terdaftar di sistem.",
    "invalid_image": "Gambar tidak valid. Silakan coba lagi.",
    "inactive": "Karyawan tidak aktif. Silakan hubungi admin.",
}


class RecognizePayload(BaseModel):
    image: str = ""


@router.get("/kiosk", response_class=HTMLResponse)
def kiosk_page(request: Request, db: Session = Depends(get_db)):
    settings = get_settings(db)
    now = now_local(settings)
    present_today = (
        db.query(func.count(Attendance.id))
        .filter(
            Attendance.date == now.date(),
            Attendance.status.in_(["hadir", "terlambat"]),
        )
        .scalar()
        or 0
    )
    total_active = db.query(func.count(Employee.id)).filter(Employee.is_active.is_(True)).scalar() or 0
    return render(
        request,
        db,
        "kiosk.html",
        kiosk_mode=True,
        present_today=present_today,
        total_active=total_active,
        kiosk_message=settings.get("kiosk_message", "Hadapkan wajah Anda ke kamera"),
    )


@router.get("/api/kiosk/status")
def kiosk_status(db: Session = Depends(get_db)):
    settings = get_settings(db)
    now = now_local(settings)
    present_today = (
        db.query(func.count(Attendance.id))
        .filter(Attendance.date == now.date(), Attendance.status.in_(["hadir", "terlambat"]))
        .scalar()
        or 0
    )
    total_active = db.query(func.count(Employee.id)).filter(Employee.is_active.is_(True)).scalar() or 0
    return {
        "ok": True,
        "server_time": now.isoformat(timespec="seconds"),
        "present_today": present_today,
        "total_active": total_active,
        "message": settings.get("kiosk_message", ""),
        "company_name": settings.get("company_name", ""),
    }


@router.post("/api/kiosk/recognize")
def kiosk_recognize(payload: RecognizePayload, request: Request, db: Session = Depends(get_db)):
    settings = get_settings(db)
    engine = request.app.state.face_engine
    threshold = float(settings.get("recognition_threshold", "60") or 60)
    result = engine.recognize(payload.image, threshold=threshold, require_single=True)

    if not result.get("ok"):
        error = result.get("error", "unknown")
        return {
            "ok": False,
            "error": error,
            "message": ERROR_MESSAGES.get(error, "Absensi gagal diproses."),
            "distance": result.get("distance"),
        }

    employee = (
        db.query(Employee).filter(Employee.face_label == result["label"]).first()
    )
    if employee is None:
        return {"ok": False, "error": "unknown", "message": ERROR_MESSAGES["unknown"]}
    if not employee.is_active:
        return {"ok": False, "error": "inactive", "message": ERROR_MESSAGES["inactive"]}

    outcome = mark_attendance(
        db, employee, settings, method="face", confidence=result.get("score")
    )
    record = outcome["record"]
    now = now_local(settings)
    return {
        "ok": True,
        "action": outcome["action"],
        "message": outcome["message"],
        "status": record.status,
        "status_label": STATUS_LABELS.get(record.status, record.status),
        "confidence": result.get("score"),
        "time": now.strftime("%H:%M:%S"),
        "date": now.strftime("%Y-%m-%d"),
        "check_in": record.check_in.strftime("%H:%M") if record.check_in else None,
        "check_out": record.check_out.strftime("%H:%M") if record.check_out else None,
        "employee": {
            "id": employee.id,
            "code": employee.employee_code,
            "name": employee.full_name,
            "department": employee.department,
            "position": employee.position,
            "initials": employee.initials,
            "photo_url": f"/media/photos/{employee.face_label}.jpg",
        },
    }


@router.get("/media/photos/{label}.jpg")
def public_photo(label: int):
    path = PHOTOS_DIR / f"{int(label)}.jpg"
    if not path.exists():
        raise HTTPException(status_code=404, detail="Foto tidak ditemukan.")
    return FileResponse(path, media_type="image/jpeg")
