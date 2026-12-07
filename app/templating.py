"""Konfigurasi Jinja2, filter format Indonesia, dan helper render."""

from __future__ import annotations

from datetime import date, datetime
from pathlib import Path

from fastapi import Request
from fastapi.templating import Jinja2Templates
from sqlalchemy.orm import Session

from .attendance_service import STATUS_LABELS
from .settings_service import WORK_DAY_NAMES, get_settings

TEMPLATES_DIR = Path(__file__).resolve().parent / "templates"
templates = Jinja2Templates(directory=str(TEMPLATES_DIR))

HARI = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"]
HARI_SINGKAT = ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"]
BULAN = [
    "Januari",
    "Februari",
    "Maret",
    "April",
    "Mei",
    "Juni",
    "Juli",
    "Agustus",
    "September",
    "Oktober",
    "November",
    "Desember",
]
BULAN_SINGKAT = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"]


def tanggal_indonesia(value: date | datetime | None, with_day: bool = True) -> str:
    if not value:
        return "-"
    day_name = HARI[value.weekday()]
    text = f"{value.day} {BULAN[value.month - 1]} {value.year}"
    return f"{day_name}, {text}" if with_day else text


def tanggal_singkat(value: date | datetime | None) -> str:
    if not value:
        return "-"
    return f"{value.day:02d} {BULAN_SINGKAT[value.month - 1]} {value.year}"


def jam(value: datetime | None, with_seconds: bool = False) -> str:
    if not value:
        return "-"
    return value.strftime("%H:%M:%S" if with_seconds else "%H:%M")


def durasi(seconds: int | float | None) -> str:
    if not seconds:
        return "-"
    minutes = int(seconds) // 60
    return f"{minutes // 60}j {minutes % 60:02d}m"


def status_label(value: str | None) -> str:
    return STATUS_LABELS.get(value or "", (value or "-").title())


templates.env.filters.update(
    {
        "tanggal": tanggal_indonesia,
        "tanggal_singkat": tanggal_singkat,
        "jam": jam,
        "durasi": durasi,
        "status_label": status_label,
    }
)
templates.env.globals.update(
    {
        "APP_NAME": "FacePresence",
        "STATUS_LABELS": STATUS_LABELS,
        "WORK_DAY_NAMES": WORK_DAY_NAMES,
        "HARI": HARI,
        "HARI_SINGKAT": HARI_SINGKAT,
        "BULAN": BULAN,
    }
)


def render(request: Request, db: Session, template: str, **context):
    context.setdefault("request", request)
    context.setdefault("flashes", request.session.pop("_flashes", []))
    context.setdefault("app_settings", get_settings(db))
    context.setdefault("path", request.url.path)
    return templates.TemplateResponse(request, template, context)
