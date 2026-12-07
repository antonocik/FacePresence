"""Logika bisnis absensi: check-in/out, izin, dan rekap laporan."""

from __future__ import annotations

import calendar
from datetime import date, datetime, timedelta

from sqlalchemy import func
from sqlalchemy.orm import Session, joinedload

from .models import Attendance, Employee, LeaveRequest
from .settings_service import now_local, parse_time, parse_work_days

STATUS_LABELS = {
    "hadir": "Hadir",
    "terlambat": "Terlambat",
    "izin": "Izin",
    "sakit": "Sakit",
    "cuti": "Cuti",
    "alpha": "Alpha",
}
LEAVE_TYPES = ("izin", "sakit", "cuti")
MIN_CHECKOUT_SECONDS = 60


def compute_status(moment: datetime, settings: dict[str, str]) -> str:
    start = parse_time(settings.get("work_start", "08:00"))
    tolerance = int(settings.get("late_tolerance", "10") or 0)
    limit = (datetime.combine(moment.date(), start) + timedelta(minutes=tolerance)).time()
    return "terlambat" if moment.time() > limit else "hadir"


def mark_attendance(
    db: Session,
    employee: Employee,
    settings: dict[str, str],
    method: str = "face",
    confidence: float | None = None,
    note: str | None = None,
) -> dict:
    now = now_local(settings)
    today = now.date()
    record = (
        db.query(Attendance)
        .filter(Attendance.employee_id == employee.id, Attendance.date == today)
        .first()
    )

    if record is not None and record.status in LEAVE_TYPES:
        return {
            "action": "on_leave",
            "record": record,
            "message": f"Anda sedang tercatat {STATUS_LABELS.get(record.status, record.status)} hari ini.",
        }

    if record is None:
        record = Attendance(
            employee_id=employee.id,
            date=today,
            check_in=now,
            status=compute_status(now, settings),
            method=method,
            confidence=confidence,
            note=note,
        )
        db.add(record)
        db.commit()
        db.refresh(record)
        return {"action": "check_in", "record": record, "message": "Absen masuk berhasil dicatat."}

    if record.check_in is None:
        record.check_in = now
        record.status = compute_status(now, settings)
        record.method = method
        record.confidence = confidence
        db.commit()
        db.refresh(record)
        return {"action": "check_in", "record": record, "message": "Absen masuk berhasil dicatat."}

    if record.check_out is None:
        if (now - record.check_in).total_seconds() < MIN_CHECKOUT_SECONDS:
            return {
                "action": "too_soon",
                "record": record,
                "message": "Anda baru saja absen masuk. Coba lagi beberapa saat lagi.",
            }
        record.check_out = now
        db.commit()
        db.refresh(record)
        return {"action": "check_out", "record": record, "message": "Absen pulang berhasil dicatat."}

    return {
        "action": "already_done",
        "record": record,
        "message": "Absensi Anda hari ini sudah lengkap (masuk & pulang).",
    }


# --------------------------------------------------------------------- leave
def _leave_marker(leave_id: int) -> str:
    return f"leave:{leave_id}"


def apply_leave(db: Session, leave: LeaveRequest, settings: dict[str, str]) -> int:
    """Buat baris absensi untuk setiap hari kerja pada rentang izin."""
    work_days = parse_work_days(settings.get("work_days", "1,2,3,4,5"))
    marker = _leave_marker(leave.id)
    created = 0
    current = leave.start_date
    while current <= leave.end_date:
        if current.isoweekday() in work_days:
            record = (
                db.query(Attendance)
                .filter(Attendance.employee_id == leave.employee_id, Attendance.date == current)
                .first()
            )
            if record is None:
                db.add(
                    Attendance(
                        employee_id=leave.employee_id,
                        date=current,
                        status=leave.leave_type,
                        method="leave",
                        note=marker,
                    )
                )
                created += 1
            elif record.method == "leave" and record.note and record.note.startswith("leave:"):
                record.status = leave.leave_type
                record.note = marker
        current += timedelta(days=1)
    db.commit()
    return created


def remove_leave_attendance(db: Session, leave_id: int) -> int:
    marker = _leave_marker(leave_id)
    deleted = (
        db.query(Attendance)
        .filter(Attendance.method == "leave", Attendance.note == marker)
        .delete(synchronize_session=False)
    )
    db.commit()
    return int(deleted or 0)


# ----------------------------------------------------------------- dashboard
def dashboard_data(db: Session, settings: dict[str, str]) -> dict:
    now = now_local(settings)
    today = now.date()
    total_employees = db.query(func.count(Employee.id)).filter(Employee.is_active.is_(True)).scalar() or 0

    records = (
        db.query(Attendance)
        .options(joinedload(Attendance.employee))
        .filter(Attendance.date == today)
        .all()
    )
    present = [r for r in records if r.status in ("hadir", "terlambat") and r.check_in]
    late = [r for r in present if r.status == "terlambat"]
    on_leave = [r for r in records if r.status in LEAVE_TYPES]
    checked_in_now = [r for r in present if r.check_out is None]
    absent = max(0, total_employees - len(present) - len(on_leave))

    series = []
    for offset in range(6, -1, -1):
        day = today - timedelta(days=offset)
        rows = (
            db.query(Attendance.status, func.count(Attendance.id))
            .filter(Attendance.date == day)
            .group_by(Attendance.status)
            .all()
        )
        counts = {status: count for status, count in rows}
        series.append(
            {
                "date": day,
                "label": day.strftime("%a"),
                "present": counts.get("hadir", 0) + counts.get("terlambat", 0),
                "late": counts.get("terlambat", 0),
            }
        )

    recent = (
        db.query(Attendance)
        .options(joinedload(Attendance.employee))
        .order_by(Attendance.date.desc(), Attendance.check_in.desc())
        .limit(8)
        .all()
    )

    departments = (
        db.query(Employee.department, func.count(Employee.id))
        .filter(Employee.is_active.is_(True))
        .group_by(Employee.department)
        .order_by(func.count(Employee.id).desc())
        .all()
    )

    return {
        "total_employees": total_employees,
        "present": len(present),
        "late": len(late),
        "on_leave": len(on_leave),
        "absent": absent,
        "checked_in_now": len(checked_in_now),
        "attendance_rate": round(len(present) / total_employees * 100) if total_employees else 0,
        "series": series,
        "recent": recent,
        "departments": [(name or "Tanpa Departemen", count) for name, count in departments],
        "today": today,
        "now": now,
    }


# -------------------------------------------------------------------- report
def month_bounds(year: int, month: int) -> tuple[date, date]:
    last_day = calendar.monthrange(year, month)[1]
    return date(year, month, 1), date(year, month, last_day)


def monthly_report(db: Session, year: int, month: int, settings: dict[str, str]) -> dict:
    first, last = month_bounds(year, month)
    today = now_local(settings).date()
    work_days = parse_work_days(settings.get("work_days", "1,2,3,4,5"))
    effective_end = min(last, today)

    workday_dates: list[date] = []
    cursor = first
    while cursor <= effective_end:
        if cursor.isoweekday() in work_days:
            workday_dates.append(cursor)
        cursor += timedelta(days=1)
    workday_count = len(workday_dates)

    employees = (
        db.query(Employee).filter(Employee.is_active.is_(True)).order_by(Employee.full_name).all()
    )
    records = (
        db.query(Attendance)
        .filter(Attendance.date >= first, Attendance.date <= last)
        .all()
    )
    by_employee: dict[int, list[Attendance]] = {}
    for record in records:
        by_employee.setdefault(record.employee_id, []).append(record)

    rows = []
    totals = {"present": 0, "late": 0, "izin": 0, "sakit": 0, "cuti": 0, "alpha": 0, "hours": 0.0}
    for employee in employees:
        emp_records = by_employee.get(employee.id, [])
        present = sum(1 for r in emp_records if r.status in ("hadir", "terlambat") and r.check_in)
        late = sum(1 for r in emp_records if r.status == "terlambat")
        izin = sum(1 for r in emp_records if r.status == "izin")
        sakit = sum(1 for r in emp_records if r.status == "sakit")
        cuti = sum(1 for r in emp_records if r.status == "cuti")
        hours = round(sum(r.work_seconds for r in emp_records) / 3600, 1)
        alpha = max(0, workday_count - present - izin - sakit - cuti)
        rate = round(present / workday_count * 100) if workday_count else 0
        rows.append(
            {
                "employee": employee,
                "present": present,
                "late": late,
                "izin": izin,
                "sakit": sakit,
                "cuti": cuti,
                "alpha": alpha,
                "hours": hours,
                "rate": rate,
            }
        )
        totals["present"] += present
        totals["late"] += late
        totals["izin"] += izin
        totals["sakit"] += sakit
        totals["cuti"] += cuti
        totals["alpha"] += alpha
        totals["hours"] += hours

    totals["hours"] = round(totals["hours"], 1)
    return {
        "rows": rows,
        "totals": totals,
        "workday_count": workday_count,
        "first": first,
        "last": last,
        "year": year,
        "month": month,
    }
