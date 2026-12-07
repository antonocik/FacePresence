"""Riwayat absensi, input manual, dan ekspor CSV."""

from __future__ import annotations

import csv
import io
from datetime import date, datetime, timedelta

from fastapi import APIRouter, Depends, Form, HTTPException, Query, Request
from fastapi.responses import HTMLResponse, RedirectResponse, Response
from sqlalchemy.orm import Session, joinedload

from ..attendance_service import STATUS_LABELS, compute_status
from ..db import get_db
from ..models import Admin, Attendance, Employee
from ..security import flash, require_admin
from ..settings_service import get_settings, now_local
from ..templating import render

router = APIRouter(prefix="/attendance", tags=["attendance"])


def _parse_date(value: str | None, fallback: date) -> date:
    if value:
        try:
            return date.fromisoformat(value)
        except ValueError:
            pass
    return fallback


def _filtered_query(
    db: Session,
    start: date,
    end: date,
    employee_id: str = "",
    status: str = "",
):
    query = db.query(Attendance).options(joinedload(Attendance.employee))
    query = query.filter(Attendance.date >= start, Attendance.date <= end)
    if employee_id and employee_id.isdigit():
        query = query.filter(Attendance.employee_id == int(employee_id))
    if status:
        query = query.filter(Attendance.status == status)
    return query.order_by(Attendance.date.desc(), Attendance.check_in.desc())


@router.get("", response_class=HTMLResponse)
def list_attendance(
    request: Request,
    start: str = Query(""),
    end: str = Query(""),
    employee_id: str = Query(""),
    status: str = Query(""),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    settings = get_settings(db)
    today = now_local(settings).date()
    start_date = _parse_date(start, today.replace(day=1))
    end_date = _parse_date(end, today)
    records = _filtered_query(db, start_date, end_date, employee_id, status).limit(1000).all()
    employees = db.query(Employee).order_by(Employee.full_name).all()

    summary = {
        "total": len(records),
        "present": sum(1 for r in records if r.status == "hadir"),
        "late": sum(1 for r in records if r.status == "terlambat"),
        "leave": sum(1 for r in records if r.status in ("izin", "sakit", "cuti")),
    }
    return render(
        request,
        db,
        "attendance/list.html",
        admin=admin,
        records=records,
        employees=employees,
        start=start_date,
        end=end_date,
        employee_id=employee_id,
        status=status,
        summary=summary,
        today=today,
    )


@router.post("/manual")
def manual_entry(
    request: Request,
    employee_id: int = Form(...),
    date_value: str = Form(..., alias="date"),
    check_in: str = Form(""),
    check_out: str = Form(""),
    status: str = Form("hadir"),
    note: str = Form(""),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = db.get(Employee, employee_id)
    if employee is None:
        raise HTTPException(status_code=404, detail="Karyawan tidak ditemukan.")

    try:
        day = date.fromisoformat(date_value)
    except ValueError:
        flash(request, "Tanggal tidak valid.", "danger")
        return RedirectResponse("/attendance", status_code=303)

    settings = get_settings(db)

    def _combine(value: str) -> datetime | None:
        if not value:
            return None
        try:
            return datetime.combine(day, datetime.strptime(value, "%H:%M").time())
        except ValueError:
            return None

    check_in_dt = _combine(check_in)
    check_out_dt = _combine(check_out)
    if check_in_dt and check_out_dt and check_out_dt < check_in_dt:
        flash(request, "Jam pulang tidak boleh lebih awal dari jam masuk.", "danger")
        return RedirectResponse("/attendance", status_code=303)

    if status not in STATUS_LABELS:
        flash(request, "Status absensi tidak valid.", "danger")
        return RedirectResponse("/attendance", status_code=303)

    if status in ("hadir", "terlambat") and check_in_dt is None:
        flash(request, "Jam masuk wajib diisi untuk status hadir/terlambat.", "danger")
        return RedirectResponse("/attendance", status_code=303)

    record = (
        db.query(Attendance)
        .filter(Attendance.employee_id == employee.id, Attendance.date == day)
        .first()
    )
    if record is None:
        record = Attendance(employee_id=employee.id, date=day)
        db.add(record)

    record.check_in = check_in_dt
    record.check_out = check_out_dt
    record.method = "manual"
    record.note = note.strip() or None
    if status == "hadir" and check_in_dt is not None:
        record.status = compute_status(check_in_dt, settings)
    else:
        record.status = status
    db.commit()
    flash(request, f"Absensi {employee.full_name} pada {day.strftime('%d/%m/%Y')} disimpan.", "success")
    return RedirectResponse("/attendance", status_code=303)


@router.post("/{attendance_id}/delete")
def delete_attendance(
    attendance_id: int,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    record = db.get(Attendance, attendance_id)
    if record is None:
        raise HTTPException(status_code=404, detail="Data absensi tidak ditemukan.")
    db.delete(record)
    db.commit()
    flash(request, "Data absensi dihapus.", "success")
    return RedirectResponse(request.headers.get("referer", "/attendance"), status_code=303)


@router.get("/export.csv")
def export_csv(
    start: str = Query(""),
    end: str = Query(""),
    employee_id: str = Query(""),
    status: str = Query(""),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    settings = get_settings(db)
    today = now_local(settings).date()
    start_date = _parse_date(start, today.replace(day=1))
    end_date = _parse_date(end, today)
    records = _filtered_query(db, start_date, end_date, employee_id, status).all()

    buffer = io.StringIO()
    writer = csv.writer(buffer, delimiter=";")
    writer.writerow(
        [
            "Tanggal",
            "Kode Karyawan",
            "Nama",
            "Departemen",
            "Jabatan",
            "Jam Masuk",
            "Jam Pulang",
            "Status",
            "Metode",
            "Keyakinan (%)",
            "Catatan",
        ]
    )
    for record in records:
        writer.writerow(
            [
                record.date.strftime("%d/%m/%Y"),
                record.employee.employee_code,
                record.employee.full_name,
                record.employee.department,
                record.employee.position,
                record.check_in.strftime("%H:%M") if record.check_in else "",
                record.check_out.strftime("%H:%M") if record.check_out else "",
                STATUS_LABELS.get(record.status, record.status),
                record.method,
                f"{record.confidence:.1f}" if record.confidence is not None else "",
                record.note or "",
            ]
        )

    filename = f"absensi_{start_date.isoformat()}_{end_date.isoformat()}.csv"
    return Response(
        content="\ufeff" + buffer.getvalue(),
        media_type="text/csv; charset=utf-8",
        headers={"Content-Disposition": f'attachment; filename="{filename}"'},
    )
