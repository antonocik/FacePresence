"""Test end-to-end aplikasi absensi wajah."""

from __future__ import annotations

import base64
import urllib.request
from datetime import date, timedelta
from pathlib import Path

import cv2
import numpy as np
import pytest
from fastapi.testclient import TestClient

from app.db import SessionLocal
from app.main import app
from app.models import Attendance, LeaveRequest

FACE_URL = "https://raw.githubusercontent.com/opencv/opencv/4.x/samples/data/lena.jpg"


@pytest.fixture(scope="session")
def face_b64() -> str:
    cached = Path("/tmp/lena.jpg")
    if not cached.exists():
        try:
            urllib.request.urlretrieve(FACE_URL, cached)
        except Exception:  # noqa: BLE001
            pytest.skip("Foto contoh tidak dapat diunduh; test pengenalan wajah dilewati.")
    return "data:image/jpeg;base64," + base64.b64encode(cached.read_bytes()).decode()


@pytest.fixture(scope="session")
def client():
    with TestClient(app) as test_client:
        yield test_client


@pytest.fixture(scope="session")
def auth(client):
    response = client.post("/login", data={"username": "admin", "password": "admin123"})
    assert response.status_code == 200
    assert "Ringkasan Kehadiran" in response.text
    return client


@pytest.fixture(scope="session")
def employee_id(auth) -> int:
    response = auth.post(
        "/employees/new",
        data={
            "employee_code": "EMP-001",
            "full_name": "Budi Santoso",
            "department": "Teknologi",
            "position": "Software Engineer",
            "email": "budi@example.com",
            "phone": "08123456789",
            "is_active": "1",
        },
        follow_redirects=False,
    )
    assert response.status_code == 303
    return int(response.headers["location"].rsplit("/", 1)[-1])


def test_health(client):
    response = client.get("/health")
    assert response.status_code == 200
    assert response.json()["status"] == "ok"


def test_redirect_to_login_when_unauthenticated():
    with TestClient(app) as anonymous:
        response = anonymous.get("/", follow_redirects=False)
        assert response.status_code == 303
        assert response.headers["location"] == "/login"
        login_page = anonymous.get("/login")
        assert login_page.status_code == 200


def test_invalid_login_flashes_error():
    with TestClient(app) as anonymous:
        response = anonymous.post("/login", data={"username": "admin", "password": "salah"})
        assert response.status_code == 200
        assert "Username atau password salah" in response.text


def test_dashboard(auth):
    response = auth.get("/")
    assert response.status_code == 200
    assert "Ringkasan Kehadiran" in response.text


def test_employee_pages(auth, employee_id):
    assert auth.get("/employees").status_code == 200
    detail = auth.get(f"/employees/{employee_id}")
    assert detail.status_code == 200
    assert "Budi Santoso" in detail.text
    edit = auth.get(f"/employees/{employee_id}/edit")
    assert edit.status_code == 200
    assert "Budi Santoso" in edit.text


def test_duplicate_employee_code_rejected(auth):
    response = auth.post(
        "/employees/new",
        data={"employee_code": "EMP-001", "full_name": "Duplikat", "is_active": "1"},
    )
    assert response.status_code == 200
    assert "sudah digunakan" in response.text


def test_face_enrollment(auth, employee_id, face_b64):
    response = auth.post(f"/employees/{employee_id}/face", json={"images": [face_b64] * 5})
    assert response.status_code == 200
    payload = response.json()
    assert payload["ok"] is True
    assert payload["saved"] == 5
    assert payload["total_samples"] == 5

    photo = auth.get(f"/employees/{employee_id}/photo")
    assert photo.status_code == 200
    assert photo.headers["content-type"].startswith("image/")

    sample = auth.get(f"/employees/{employee_id}/face/samples/0")
    assert sample.status_code == 200


def test_kiosk_recognizes_enrolled_face(auth, employee_id, face_b64):
    first = auth.post("/api/kiosk/recognize", json={"image": face_b64})
    assert first.status_code == 200
    data = first.json()
    assert data["ok"] is True
    assert data["employee"]["id"] == employee_id
    assert data["action"] == "check_in"
    assert data["status"] in ("hadir", "terlambat")
    assert data["confidence"] > 60

    second = auth.post("/api/kiosk/recognize", json={"image": face_b64})
    assert second.json()["action"] == "too_soon"


def test_kiosk_rejects_blank_image(auth):
    blank = np.full((240, 240, 3), 255, dtype=np.uint8)
    ok, buffer = cv2.imencode(".jpg", blank)
    assert ok
    payload = "data:image/jpeg;base64," + base64.b64encode(buffer.tobytes()).decode()
    response = auth.post("/api/kiosk/recognize", json={"image": payload})
    data = response.json()
    assert data["ok"] is False
    assert data["error"] in ("no_face", "unknown")


def test_kiosk_status(auth):
    response = auth.get("/api/kiosk/status")
    assert response.status_code == 200
    payload = response.json()
    assert payload["ok"] is True
    assert payload["total_active"] >= 1


def test_manual_attendance_and_csv_export(auth, employee_id):
    day = (date.today() - timedelta(days=1)).isoformat()
    response = auth.post(
        "/attendance/manual",
        data={
            "employee_id": str(employee_id),
            "date": day,
            "check_in": "08:05",
            "check_out": "17:10",
            "status": "hadir",
            "note": "koreksi manual",
        },
        follow_redirects=False,
    )
    assert response.status_code == 303

    page = auth.get(f"/attendance?start={day}&end={day}&employee_id={employee_id}")
    assert page.status_code == 200
    assert "Manual" in page.text

    export = auth.get(f"/attendance/export.csv?start={day}&end={day}&employee_id={employee_id}")
    assert export.status_code == 200
    assert "Kode Karyawan" in export.text
    assert "Budi Santoso" in export.text


def test_leave_approval_creates_attendance(auth, employee_id):
    start = date.today() - timedelta(days=20)
    end = start + timedelta(days=2)
    response = auth.post(
        "/leave/new",
        data={
            "employee_id": str(employee_id),
            "leave_type": "izin",
            "start_date": start.isoformat(),
            "end_date": end.isoformat(),
            "reason": "Keperluan keluarga",
        },
        follow_redirects=False,
    )
    assert response.status_code == 303

    with SessionLocal() as db:
        leave = db.query(LeaveRequest).order_by(LeaveRequest.id.desc()).first()
        assert leave is not None
        leave_id = leave.id

    approve = auth.post(f"/leave/{leave_id}/approve", follow_redirects=False)
    assert approve.status_code == 303

    with SessionLocal() as db:
        rows = (
            db.query(Attendance)
            .filter(Attendance.employee_id == employee_id, Attendance.method == "leave")
            .all()
        )
    assert len(rows) >= 1
    assert all(row.status == "izin" for row in rows)


def test_reports_page(auth):
    response = auth.get("/reports")
    assert response.status_code == 200
    assert "Rekap per Karyawan" in response.text
    export = auth.get("/reports/export.csv")
    assert export.status_code == 200
    assert "Kehadiran" in export.text


def test_update_settings(auth):
    response = auth.post(
        "/settings",
        data={
            "company_name": "PT Uji Coba",
            "work_start": "08:00",
            "work_end": "17:00",
            "late_tolerance": "10",
            "recognition_threshold": "62",
            "timezone": "Asia/Jakarta",
            "kiosk_message": "Silakan absen",
            "work_days": ["1", "2", "3", "4", "5"],
        },
        follow_redirects=False,
    )
    assert response.status_code == 303
    page = auth.get("/settings")
    assert "PT Uji Coba" in page.text
