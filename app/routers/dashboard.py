"""Halaman dashboard ringkasan absensi."""

from __future__ import annotations

from fastapi import APIRouter, Depends, Request
from fastapi.responses import HTMLResponse
from sqlalchemy.orm import Session

from ..attendance_service import dashboard_data
from ..db import get_db
from ..models import Admin
from ..security import require_admin
from ..settings_service import get_settings
from ..templating import render

router = APIRouter(tags=["dashboard"])


@router.get("/", response_class=HTMLResponse)
def dashboard(
    request: Request,
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    settings = get_settings(db)
    data = dashboard_data(db, settings)
    return render(request, db, "dashboard.html", admin=admin, data=data)
