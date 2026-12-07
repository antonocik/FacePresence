"""Laporan rekap absensi bulanan dan ekspor."""

from __future__ import annotations

import csv
import io
from datetime import date

from fastapi import APIRouter, Depends, Query, Request
from fastapi.responses import HTMLResponse, Response
from sqlalchemy.orm import Session

from ..attendance_service import monthly_report
from ..db import get_db
from ..models import Admin
from ..security import require_admin
from ..settings_service import get_settings, now_local
from ..templating import BULAN, render

router = APIRouter(prefix="/reports", tags=["reports"])


def _month_options(today: date | None = None) -> list[dict[str, str]]:
    today = today or date.today()
    options = []
    year, month = today.year, today.month
    for _ in range(12):
        options.append({"value": f"{year}-{month:02d}", "label": f"{BULAN[month - 1]} {year}"})
        month -= 1
        if month == 0:
            month = 12
            year -= 1
    return options


def _parse_month(value: str | None, today: date | None = None) -> tuple[int, int]:
    if value:
        try:
            year_text, month_text = value.split("-")
            year, month = int(year_text), int(month_text)
            if 1 <= month <= 12 and 2000 <= year <= 2100:
                return year, month
        except ValueError:
            pass
    today = today or date.today()
    return today.year, today.month


@router.get("", response_class=HTMLResponse)
def report_page(
    request: Request,
    month: str = Query(""),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    settings = get_settings(db)
    today = now_local(settings).date()
    year, month_number = _parse_month(month, today)
    report = monthly_report(db, year, month_number, settings)
    return render(
        request,
        db,
        "reports/index.html",
        admin=admin,
        report=report,
        selected=f"{year}-{month_number:02d}",
        month_options=_month_options(today),
    )


@router.get("/export.csv")
def report_csv(
    month: str = Query(""),
    db: Session = Depends(get_db),
    admin: Admin = Depends(require_admin),
):
    settings = get_settings(db)
    today = now_local(settings).date()
    year, month_number = _parse_month(month, today)
    report = monthly_report(db, year, month_number, settings)

    buffer = io.StringIO()
    writer = csv.writer(buffer, delimiter=";")
    writer.writerow(
        [
            "Kode Karyawan",
            "Nama",
            "Departemen",
            "Hadir",
            "Terlambat",
            "Izin",
            "Sakit",
            "Cuti",
            "Alpha",
            "Total Jam Kerja",
            "Kehadiran (%)",
        ]
    )
    for row in report["rows"]:
        employee = row["employee"]
        writer.writerow(
            [
                employee.employee_code,
                employee.full_name,
                employee.department,
                row["present"],
                row["late"],
                row["izin"],
                row["sakit"],
                row["cuti"],
                row["alpha"],
                row["hours"],
                row["rate"],
            ]
        )
    totals = report["totals"]
    writer.writerow(
        [
            "TOTAL",
            "",
            "",
            totals["present"],
            totals["late"],
            totals["izin"],
            totals["sakit"],
            totals["cuti"],
            totals["alpha"],
            totals["hours"],
            "",
        ]
    )

    filename = f"rekap_absensi_{year}-{month_number:02d}.csv"
    return Response(
        content="\ufeff" + buffer.getvalue(),
        media_type="text/csv; charset=utf-8",
        headers={"Content-Disposition": f'attachment; filename="{filename}"'},
    )
