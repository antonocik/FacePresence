"""Manajemen data karyawan dan pendaftaran wajah."""

from __future__ import annotations

from fastapi import APIRouter, Depends, Form, HTTPException, Request
from fastapi.responses import FileResponse, HTMLResponse, JSONResponse, RedirectResponse
from pydantic import BaseModel, Field
from sqlalchemy import func, or_
from sqlalchemy.orm import Session

from ..db import FACES_DIR, PHOTOS_DIR, get_db
from ..models import Admin, Attendance, Employee
from ..security import flash, require_admin
from ..templating import render

router = APIRouter(prefix="/employees", tags=["employees"])


class FacePayload(BaseModel):
    images: list[str] = Field(default_factory=list)


def _get_employee(db: Session, employee_id: int) -> Employee:
    employee = db.get(Employee, employee_id)
    if employee is None:
        raise HTTPException(status_code=404, detail="Karyawan tidak ditemukan.")
    return employee


def _next_label(db: Session) -> int:
    current = db.query(func.max(Employee.face_label)).scalar() or 0
    return int(current) + 1


@router.get("", response_class=HTMLResponse)
def list_employees(
    request: Request,
    q: str = "",
    department: str = "",
    status: str = "",
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    query = db.query(Employee)
    if q.strip():
        term = f"%{q.strip()}%"
        query = query.filter(
            or_(
                Employee.full_name.ilike(term),
                Employee.employee_code.ilike(term),
                Employee.position.ilike(term),
            )
        )
    if department:
        query = query.filter(Employee.department == department)
    if status == "active":
        query = query.filter(Employee.is_active.is_(True))
    elif status == "inactive":
        query = query.filter(Employee.is_active.is_(False))

    employees = query.order_by(Employee.full_name).all()
    departments = [
        row[0]
        for row in db.query(Employee.department).distinct().order_by(Employee.department).all()
        if row[0]
    ]
    engine = request.app.state.face_engine
    return render(
        request,
        db,
        "employees/list.html",
        admin=admin,
        employees=employees,
        departments=departments,
        q=q,
        department=department,
        status=status,
        face_labels=engine.labels_with_samples(),
    )


@router.get("/new", response_class=HTMLResponse)
def new_employee_page(request: Request, db: Session = Depends(get_db), admin: Admin = Depends(require_admin)):
    return render(request, db, "employees/form.html", admin=admin, values={}, mode="new")


@router.post("/new")
def create_employee(
    request: Request,
    employee_code: str = Form(...),
    full_name: str = Form(...),
    department: str = Form(""),
    position: str = Form(""),
    email: str = Form(""),
    phone: str = Form(""),
    is_active: str | None = Form(None),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    values = {
        "employee_code": employee_code.strip().upper(),
        "full_name": full_name.strip(),
        "department": department.strip(),
        "position": position.strip(),
        "email": email.strip(),
        "phone": phone.strip(),
        "is_active": bool(is_active),
    }
    if not values["employee_code"] or not values["full_name"]:
        return render(
            request, db, "employees/form.html", admin=admin, values=values, mode="new",
            error="Kode dan nama karyawan wajib diisi.",
        )
    exists = db.query(Employee).filter(func.upper(Employee.employee_code) == values["employee_code"]).first()
    if exists:
        return render(
            request, db, "employees/form.html", admin=admin, values=values, mode="new",
            error="Kode karyawan sudah digunakan.",
        )

    employee = Employee(**values, face_label=_next_label(db))
    db.add(employee)
    db.commit()
    flash(request, f"Karyawan {employee.full_name} berhasil ditambahkan. Lanjutkan pendaftaran wajah.", "success")
    return RedirectResponse(f"/employees/{employee.id}", status_code=303)


@router.get("/{employee_id}", response_class=HTMLResponse)
def employee_detail(
    employee_id: int,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = _get_employee(db, employee_id)
    engine = request.app.state.face_engine
    attendances = (
        db.query(Attendance)
        .filter(Attendance.employee_id == employee.id)
        .order_by(Attendance.date.desc())
        .limit(30)
        .all()
    )
    samples = engine.sample_count(employee.face_label) if employee.face_label else 0
    return render(
        request,
        db,
        "employees/detail.html",
        admin=admin,
        employee=employee,
        attendances=attendances,
        samples=samples,
    )


@router.get("/{employee_id}/edit", response_class=HTMLResponse)
def edit_employee_page(
    employee_id: int,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = _get_employee(db, employee_id)
    values = {
        "employee_code": employee.employee_code,
        "full_name": employee.full_name,
        "department": employee.department,
        "position": employee.position,
        "email": employee.email or "",
        "phone": employee.phone or "",
        "is_active": employee.is_active,
    }
    return render(request, db, "employees/form.html", admin=admin, values=values, mode="edit", employee=employee)


@router.post("/{employee_id}/edit")
def update_employee(
    employee_id: int,
    request: Request,
    employee_code: str = Form(...),
    full_name: str = Form(...),
    department: str = Form(""),
    position: str = Form(""),
    email: str = Form(""),
    phone: str = Form(""),
    is_active: str | None = Form(None),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = _get_employee(db, employee_id)
    values = {
        "employee_code": employee_code.strip().upper(),
        "full_name": full_name.strip(),
        "department": department.strip(),
        "position": position.strip(),
        "email": email.strip(),
        "phone": phone.strip(),
        "is_active": bool(is_active),
    }
    duplicate = (
        db.query(Employee)
        .filter(func.upper(Employee.employee_code) == values["employee_code"], Employee.id != employee.id)
        .first()
    )
    if duplicate:
        return render(
            request, db, "employees/form.html", admin=admin, values=values, mode="edit",
            employee=employee, error="Kode karyawan sudah digunakan.",
        )
    for key, value in values.items():
        setattr(employee, key, value)
    db.commit()
    flash(request, "Data karyawan diperbarui.", "success")
    return RedirectResponse(f"/employees/{employee.id}", status_code=303)


@router.post("/{employee_id}/toggle")
def toggle_employee(
    employee_id: int,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = _get_employee(db, employee_id)
    employee.is_active = not employee.is_active
    db.commit()
    flash(
        request,
        f"{employee.full_name} {'diaktifkan' if employee.is_active else 'dinonaktifkan'}.",
        "success",
    )
    return RedirectResponse(request.headers.get("referer", "/employees"), status_code=303)


@router.post("/{employee_id}/delete")
def delete_employee(
    employee_id: int,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = _get_employee(db, employee_id)
    name = employee.full_name
    label = employee.face_label
    db.delete(employee)
    db.commit()
    if label:
        request.app.state.face_engine.remove_label(label)
    flash(request, f"Karyawan {name} dihapus.", "success")
    return RedirectResponse("/employees", status_code=303)


@router.get("/{employee_id}/photo")
def employee_photo(employee_id: int, db: Session = Depends(get_db), admin: Admin = Depends(require_admin)):
    employee = _get_employee(db, employee_id)
    path = PHOTOS_DIR / f"{employee.face_label}.jpg" if employee.face_label else None
    if not path or not path.exists():
        raise HTTPException(status_code=404, detail="Foto belum tersedia.")
    return FileResponse(path, media_type="image/jpeg")


@router.get("/{employee_id}/face/samples/{index}")
def face_sample(
    employee_id: int,
    index: int,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = _get_employee(db, employee_id)
    if not employee.face_label:
        raise HTTPException(status_code=404, detail="Sampel tidak ditemukan.")
    files = sorted((FACES_DIR / str(employee.face_label)).glob("*.png"))
    if index < 0 or index >= len(files):
        raise HTTPException(status_code=404, detail="Sampel tidak ditemukan.")
    return FileResponse(files[index], media_type="image/png")


@router.post("/{employee_id}/face")
def enroll_face(
    employee_id: int,
    payload: FacePayload,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = _get_employee(db, employee_id)
    if not payload.images:
        return JSONResponse({"ok": False, "message": "Tidak ada gambar yang dikirim."}, status_code=400)
    if employee.face_label is None:
        employee.face_label = _next_label(db)
        db.commit()

    engine = request.app.state.face_engine
    result = engine.enroll(employee.face_label, payload.images[:8])
    if result["saved"] == 0:
        return JSONResponse(
            {
                "ok": False,
                "message": "Wajah tidak terdeteksi pada gambar. Pastikan pencahayaan cukup dan wajah terlihat jelas.",
                **result,
            },
            status_code=422,
        )
    return {
        "ok": True,
        "message": f"{result['saved']} sampel wajah tersimpan. Total {result['total_samples']} sampel.",
        "samples": engine.sample_count(employee.face_label),
        **result,
    }


@router.post("/{employee_id}/face/reset")
def reset_face(
    employee_id: int,
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    employee = _get_employee(db, employee_id)
    if employee.face_label:
        request.app.state.face_engine.remove_label(employee.face_label)
    flash(request, f"Data wajah {employee.full_name} dihapus. Silakan daftarkan ulang.", "success")
    return RedirectResponse(f"/employees/{employee.id}", status_code=303)
