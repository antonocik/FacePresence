"""Login dan logout administrator."""

from __future__ import annotations

from fastapi import APIRouter, Depends, Form, Request
from fastapi.responses import HTMLResponse, RedirectResponse
from sqlalchemy import func
from sqlalchemy.orm import Session

from ..db import get_db
from ..models import Admin
from ..security import flash, verify_password
from ..templating import render

router = APIRouter(tags=["auth"])


@router.get("/login", response_class=HTMLResponse)
def login_page(request: Request, db: Session = Depends(get_db)):
    if request.session.get("admin_id"):
        return RedirectResponse("/", status_code=303)
    return render(request, db, "login.html")


@router.post("/login")
def login_submit(
    request: Request,
    username: str = Form(...),
    password: str = Form(...),
    db: Session = Depends(get_db),
):
    admin = (
        db.query(Admin)
        .filter(func.lower(Admin.username) == username.strip().lower())
        .first()
    )
    if admin is None or not verify_password(password, admin.password_hash):
        flash(request, "Username atau password salah.", "danger")
        return RedirectResponse("/login", status_code=303)

    request.session.clear()
    request.session["admin_id"] = admin.id
    flash(request, f"Selamat datang, {admin.name}.", "success")
    return RedirectResponse("/", status_code=303)


@router.post("/logout")
def logout(request: Request):
    request.session.clear()
    return RedirectResponse("/login", status_code=303)
