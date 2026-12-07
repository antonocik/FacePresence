"""Pengaturan aplikasi (jam kerja, toleransi, zona waktu) yang tersimpan di DB."""

from __future__ import annotations

from datetime import datetime, time, timedelta, timezone, tzinfo
from functools import lru_cache
from zoneinfo import ZoneInfo

from sqlalchemy.orm import Session

from .models import Setting

DEFAULT_SETTINGS: dict[str, str] = {
    "company_name": "PT Nusantara Digital",
    "work_start": "08:00",
    "work_end": "17:00",
    "late_tolerance": "10",
    "work_days": "1,2,3,4,5",
    "recognition_threshold": "60",
    "timezone": "Asia/Jakarta",
    "kiosk_message": "Hadapkan wajah Anda ke kamera untuk absen",
}

WORK_DAY_NAMES = {1: "Senin", 2: "Selasa", 3: "Rabu", 4: "Kamis", 5: "Jumat", 6: "Sabtu", 7: "Minggu"}


FALLBACK_UTC_OFFSETS = {
    "Asia/Jakarta": 7,
    "Asia/Makassar": 8,
    "Asia/Jayapura": 9,
    "Asia/Singapore": 8,
    "UTC": 0,
}


@lru_cache(maxsize=8)
def _zone(name: str) -> tzinfo:
    try:
        return ZoneInfo(name)
    except Exception:
        # Sistem tanpa database tzdata: pakai offset tetap agar aplikasi tetap jalan.
        return timezone(timedelta(hours=FALLBACK_UTC_OFFSETS.get(name, 7)))


def get_settings(db: Session) -> dict[str, str]:
    values = dict(DEFAULT_SETTINGS)
    for row in db.query(Setting).all():
        if row.value is not None:
            values[row.key] = row.value
    return values


def get_setting(db: Session, key: str, default: str | None = None) -> str:
    row = db.get(Setting, key)
    if row is not None and row.value is not None:
        return row.value
    return DEFAULT_SETTINGS.get(key, default or "")


def set_setting(db: Session, key: str, value: str) -> None:
    row = db.get(Setting, key)
    if row is None:
        db.add(Setting(key=key, value=str(value)))
    else:
        row.value = str(value)


def save_settings(db: Session, data: dict[str, str]) -> None:
    for key, value in data.items():
        set_setting(db, key, value)
    db.commit()


def parse_time(value: str, fallback: str = "08:00") -> time:
    try:
        hour, minute = value.strip().split(":")[:2]
        return time(int(hour), int(minute))
    except (ValueError, AttributeError):
        hour, minute = fallback.split(":")
        return time(int(hour), int(minute))


def parse_work_days(value: str) -> set[int]:
    days: set[int] = set()
    for part in str(value).replace(" ", "").split(","):
        if part.isdigit() and 1 <= int(part) <= 7:
            days.add(int(part))
    return days or {1, 2, 3, 4, 5}


def now_local(settings: dict[str, str] | None = None) -> datetime:
    tz_name = (settings or {}).get("timezone", DEFAULT_SETTINGS["timezone"])
    return datetime.now(_zone(tz_name)).replace(tzinfo=None, microsecond=0)


def work_seconds(settings: dict[str, str]) -> int:
    start = parse_time(settings.get("work_start", "08:00"))
    end = parse_time(settings.get("work_end", "17:00"))
    seconds = (end.hour * 3600 + end.minute * 60) - (start.hour * 3600 + start.minute * 60)
    return seconds if seconds > 0 else 9 * 3600
