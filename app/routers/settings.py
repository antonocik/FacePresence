"""Pengaturan aplikasi, ubah password, dan latih ulang model wajah."""

from __future__ import annotations

import re

from fastapi import APIRouter, Depends, Form, Request
from fastapi.responses import HTMLResponse, RedirectResponse
from sqlalchemy.orm import Session

from ..db import get_db
from ..models import Admin
from ..security import flash, hash_password, require_admin, verify_password
from ..settings_service import DEFAULT_SETTINGS, get_settings, save_settings
from ..templating import render

router = APIRouter(prefix="/settings", tags=["settings"])

TIME_PATTERN = re.compile(r"^([01]?\d|2[0-3]):[0-5]\d$")
TIMEZONES = ["Asia/Jakarta", "Asia/Makassar", "Asia/Jayapura", "Asia/Singapore", "UTC"]


@router.get("", response_class=HTMLResponse)
def settings_page(request: Request, db: Session = Depends(get_db), admin: Admin = Depends(require_admin)):
    return render(
        request,
        db,
        "settings.html",
        admin=admin,
        settings=get_settings(db),
        timezones=TIMEZONES,
        work_day_set={int(day) for day in settings_work_days(db)},
    )


def settings_work_days(db: Session) -> list[str]:
    raw = get_settings(db).get("work_days", DEFAULT_SETTINGS["work_days"])
    return [part for part in raw.split(",") if part.strip()]


@router.post("")
def save_general_settings(
    request: Request,
    company_name: str = Form(...),
    work_start: str = Form(...),
    work_end: str = Form(...),
    late_tolerance: int = Form(...),
    recognition_threshold: int = Form(...),
    timezone: str = Form(...),
    kiosk_message: str = Form(""),
    work_days: list[str] = Form(default=[]),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    errors: list[str] = []
    if not company_name.strip():
        errors.append("Nama perusahaan wajib diisi.")
    if not TIME_PATTERN.match(work_start.strip()) or not TIME_PATTERN.match(work_end.strip()):
        errors.append("Format jam harus HH:MM (contoh 08:00).")
    if not 0 <= late_tolerance <= 180:
        errors.append("Toleransi keterlambatan harus antara 0-180 menit.")
    if not 30 <= recognition_threshold <= 95:
        errors.append("Ambang pengenalan wajah harus antara 30-95.")
    if timezone not in TIMEZONES:
        errors.append("Zona waktu tidak valid.")
    if not work_days:
        errors.append("Pilih minimal satu hari kerja.")

    if errors:
        for message in errors:
            flash(request, message, "danger")
        return RedirectResponse("/settings", status_code=303)

    save_settings(
        db,
        {
            "company_name": company_name.strip(),
            "work_start": work_start.strip().zfill(5),
            "work_end": work_end.strip().zfill(5),
            "late_tolerance": str(late_tolerance),
            "recognition_threshold": str(recognition_threshold),
            "timezone": timezone,
            "kiosk_message": kiosk_message.strip(),
            "work_days": ",".join(sorted(work_days, key=int)),
        },
    )
    flash(request, "Pengaturan berhasil disimpan.", "success")
    return RedirectResponse("/settings", status_code=303)


@router.post("/password")
def change_password(
    request: Request,
    current_password: str = Form(...),
    new_password: str = Form(...),
    confirm_password: str = Form(...),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    if not verify_password(current_password, admin.password_hash):
        flash(request, "Password saat ini tidak sesuai.", "danger")
    elif len(new_password) < 6:
        flash(request, "Password baru minimal 6 karakter.", "danger")
    elif new_password != confirm_password:
        flash(request, "Konfirmasi password tidak sama.", "danger")
    else:
        admin.password_hash = hash_password(new_password)
        db.commit()
        flash(request, "Password berhasil diubah.", "success")
    return RedirectResponse("/settings", status_code=303)


@router.post("/retrain")
def retrain_model(
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    result = request.app.state.face_engine.train()
    if result["samples"]:
        flash(request, f"Model wajah dilatih ulang: {result['employees']} karyawan, {result['samples']} sampel.", "success")
    else:
        flash(request, "Belum ada sampel wajah untuk dilatih.", "danger")
    return RedirectResponse("/settings", status_code=303)
