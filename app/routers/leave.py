"""Pengajuan izin, sakit, dan cuti."""

from __future__ import annotations

from datetime import date, datetime, timezone

from fastapi import APIRouter, Depends, Form, HTTPException, Query, Request
from fastapi.responses import HTMLResponse, RedirectResponse
from sqlalchemy.orm import Session, joinedload

from ..attendance_service import LEAVE_TYPES, apply_leave, remove_leave_attendance
from ..db import get_db
from ..models import Admin, Employee, LeaveRequest
from ..security import flash, require_admin
from ..settings_service import get_settings, now_local
from ..templating import render

router = APIRouter(prefix="/leave", tags=["leave"])


@router.get("", response_class=HTMLResponse)
def list_leave(
    request: Request,
    status: str = Query(""),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    query = db.query(LeaveRequest).options(joinedload(LeaveRequest.employee))
    if status in ("pending", "approved", "rejected"):
        query = query.filter(LeaveRequest.status == status)
    requests = query.order_by(LeaveRequest.created_at.desc()).limit(500).all()
    employees = db.query(Employee).filter(Employee.is_active.is_(True)).order_by(Employee.full_name).all()
    summary = {
        "pending": db.query(LeaveRequest).filter(LeaveRequest.status == "pending").count(),
        "approved": db.query(LeaveRequest).filter(LeaveRequest.status == "approved").count(),
        "rejected": db.query(LeaveRequest).filter(LeaveRequest.status == "rejected").count(),
    }
    return render(
        request,
        db,
        "leave/list.html",
        admin=admin,
        requests=requests,
        employees=employees,
        status=status,
        summary=summary,
        today=now_local(get_settings(db)).date(),
    )


@router.post("/new")
def create_leave(
    request: Request,
    employee_id: int = Form(...),
    leave_type: str = Form(...),
    start_date: str = Form(...),
    end_date: str = Form(...),
    reason: str = Form(""),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = db.get(Employee, employee_id)
    if employee is None:
        raise HTTPException(status_code=404, detail="Karyawan tidak ditemukan.")
    if leave_type not in LEAVE_TYPES:
        flash(request, "Jenis izin tidak valid.", "danger")
        return RedirectResponse("/leave", status_code=303)
    try:
        start = date.fromisoformat(start_date)
        end = date.fromisoformat(end_date)
    except ValueError:
        flash(request, "Tanggal tidak valid.", "danger")
        return RedirectResponse("/leave", status_code=303)
    if end < start:
        flash(request, "Tanggal selesai tidak boleh sebelum tanggal mulai.", "danger")
        return RedirectResponse("/leave", status_code=303)

    leave = LeaveRequest(
        employee_id=employee.id,
        leave_type=leave_type,
        start_date=start,
        end_date=end,
        reason=reason.strip() or None,
        status="pending",
    )
    db.add(leave)
    db.commit()
    flash(request, f"Pengajuan {leave_type} untuk {employee.full_name} dibuat dan menunggu persetujuan.", "success")
    return RedirectResponse("/leave", status_code=303)


@router.post("/{leave_id}/approve")
def approve_leave(
    leave_id: int,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    leave = db.get(LeaveRequest, leave_id)
    if leave is None:
        raise HTTPException(status_code=404, detail="Pengajuan tidak ditemukan.")
    leave.status = "approved"
    leave.decided_at = datetime.now(timezone.utc).replace(tzinfo=None)
    db.commit()
    created = apply_leave(db, leave, get_settings(db))
    flash(request, f"Pengajuan disetujui. {created} hari kerja ditandai sebagai {leave.leave_type}.", "success")
    return RedirectResponse("/leave", status_code=303)


@router.post("/{leave_id}/reject")
def reject_leave(
    leave_id: int,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    leave = db.get(LeaveRequest, leave_id)
    if leave is None:
        raise HTTPException(status_code=404, detail="Pengajuan tidak ditemukan.")
    leave.status = "rejected"
    leave.decided_at = datetime.now(timezone.utc).replace(tzinfo=None)
    db.commit()
    remove_leave_attendance(db, leave.id)
    flash(request, "Pengajuan ditolak.", "success")
    return RedirectResponse("/leave", status_code=303)


@router.post("/{leave_id}/delete")
def delete_leave(
    leave_id: int,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    leave = db.get(LeaveRequest, leave_id)
    if leave is None:
        raise HTTPException(status_code=404, detail="Pengajuan tidak ditemukan.")
    remove_leave_attendance(db, leave.id)
    db.delete(leave)
    db.commit()
    flash(request, "Pengajuan dihapus.", "success")
    return RedirectResponse("/leave", status_code=303)
