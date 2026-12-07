"""Isi database dengan data contoh untuk demo.

Jalankan:  python -m app.seed
Opsional:  python -m app.seed --with-demo-face   (unduh 1 foto contoh untuk uji kiosk)
"""

from __future__ import annotations

import argparse
import random
import urllib.request
from datetime import datetime, timedelta, timezone
from pathlib import Path

from .attendance_service import apply_leave
from .db import FACES_DIR, MODEL_PATH, PHOTOS_DIR, SessionLocal, init_db
from .face_engine import FaceEngine
from .models import Admin, Attendance, Employee, LeaveRequest
from .security import hash_password
from .settings_service import get_settings, now_local, parse_time, parse_work_days

DEMO_EMPLOYEES = [
    ("EMP-001", "Budi Santoso", "Teknologi", "Software Engineer", "budi@nusantara.co.id", "0812-3456-7801"),
    ("EMP-002", "Siti Aminah", "SDM", "HR Officer", "siti@nusantara.co.id", "0812-3456-7802"),
    ("EMP-003", "Agus Wijaya", "Keuangan", "Accountant", "agus@nusantara.co.id", "0812-3456-7803"),
    ("EMP-004", "Dewi Lestari", "Pemasaran", "Marketing Specialist", "dewi@nusantara.co.id", "0812-3456-7804"),
    ("EMP-005", "Rizky Pratama", "Operasional", "Supervisor", "rizky@nusantara.co.id", "0812-3456-7805"),
    ("EMP-006", "Nur Aisyah", "Teknologi", "QA Engineer", "nur@nusantara.co.id", "0812-3456-7806"),
    ("EMP-007", "Hendra Gunawan", "Operasional", "Staff Gudang", "hendra@nusantara.co.id", "0812-3456-7807"),
    ("EMP-008", "Maya Putri", "SDM", "Recruiter", "maya@nusantara.co.id", "0812-3456-7808"),
]

DEMO_FACE_URL = "https://raw.githubusercontent.com/opencv/opencv/4.x/samples/data/lena.jpg"


def ensure_admin(db) -> None:
    if db.query(Admin).first() is None:
        db.add(Admin(username="admin", password_hash=hash_password("admin123"), name="Administrator"))
        db.commit()
        print("✓ Akun admin dibuat (admin / admin123)")


def create_employees(db) -> list[Employee]:
    employees: list[Employee] = []
    for index, (code, name, dept, position, email, phone) in enumerate(DEMO_EMPLOYEES, start=1):
        employee = Employee(
            employee_code=code,
            full_name=name,
            department=dept,
            position=position,
            email=email,
            phone=phone,
            face_label=index,
            is_active=True,
        )
        db.add(employee)
        employees.append(employee)
    db.commit()
    print(f"✓ {len(employees)} karyawan contoh dibuat")
    return employees


def create_attendance(db, employees: list[Employee], settings: dict[str, str]) -> int:
    rng = random.Random(20241207)
    work_days = parse_work_days(settings.get("work_days", "1,2,3,4,5"))
    start = parse_time(settings.get("work_start", "08:00"))
    end = parse_time(settings.get("work_end", "17:00"))
    tolerance = int(settings.get("late_tolerance", "10"))
    now = now_local(settings)
    today = now.date()
    work_minutes = (end.hour * 60 + end.minute) - (start.hour * 60 + start.minute)
    existing = {(row[0], row[1]) for row in db.query(Attendance.employee_id, Attendance.date).all()}
    created = 0

    for offset in range(30, -1, -1):
        day = today - timedelta(days=offset)
        if day.isoweekday() not in work_days:
            continue
        for employee in employees:
            if (employee.id, day) in existing:
                continue  # sudah ada (mis. izin yang disetujui)
            roll = rng.random()
            if roll < 0.07:
                continue  # alpha
            if roll < 0.11:
                continue  # izin (dibuat terpisah)
            late = rng.random() < 0.18
            if late:
                check_in_minutes = start.hour * 60 + start.minute + rng.randint(11, 55)
            else:
                check_in_minutes = start.hour * 60 + start.minute + rng.randint(-30, 9)
            check_in = datetime.combine(day, datetime.min.time()) + timedelta(minutes=check_in_minutes)
            if check_in > now:
                continue  # jangan membuat absensi di masa depan
            if day == today and rng.random() < 0.45:
                check_out = None  # masih di kantor
            else:
                check_out = check_in + timedelta(minutes=work_minutes + rng.randint(-15, 40))
                if check_out > now:
                    check_out = None
            limit = (datetime.combine(day, start) + timedelta(minutes=tolerance)).time()
            status = "terlambat" if check_in.time() > limit else "hadir"
            db.add(
                Attendance(
                    employee_id=employee.id,
                    date=day,
                    check_in=check_in,
                    check_out=check_out,
                    status=status,
                    method="face",
                    confidence=round(rng.uniform(82, 97), 1),
                )
            )
            created += 1
    db.commit()
    print(f"✓ {created} catatan absensi historis dibuat")
    return created


def create_leaves(db, employees: list[Employee], settings: dict[str, str]) -> None:
    today = now_local(settings).date()
    approved = LeaveRequest(
        employee_id=employees[3].id,
        leave_type="sakit",
        start_date=today - timedelta(days=6),
        end_date=today - timedelta(days=5),
        reason="Demam dan sakit tenggorokan, surat dokter terlampir.",
        status="approved",
        decided_at=datetime.now(timezone.utc).replace(tzinfo=None),
    )
    pending = LeaveRequest(
        employee_id=employees[5].id,
        leave_type="izin",
        start_date=today + timedelta(days=2),
        end_date=today + timedelta(days=2),
        reason="Menghadiri acara keluarga.",
        status="pending",
    )
    db.add_all([approved, pending])
    db.commit()
    apply_leave(db, approved, settings)
    print("✓ 2 pengajuan izin contoh dibuat (1 disetujui, 1 menunggu)")


def enroll_demo_face(employees: list[Employee]) -> None:
    target = Path("/tmp/facepresence_demo_face.jpg")
    try:
        urllib.request.urlretrieve(DEMO_FACE_URL, target)
    except Exception as error:  # noqa: BLE001
        print(f"! Gagal mengunduh foto demo ({error}). Pendaftaran wajah dilewati.")
        return

    engine = FaceEngine(FACES_DIR, PHOTOS_DIR, MODEL_PATH)
    employee = employees[0]
    import base64

    payload = "data:image/jpeg;base64," + base64.b64encode(target.read_bytes()).decode()
    result = engine.enroll(employee.face_label, [payload] * 5)
    print(
        f"✓ Wajah demo didaftarkan untuk {employee.full_name}: "
        f"{result['saved']} sampel (total model {result['total_samples']} sampel)"
    )
    print("  Gunakan foto contoh Lena (OpenCV sample) untuk menguji kiosk.")


def main() -> None:
    parser = argparse.ArgumentParser(description="Seed data demo FacePresence")
    parser.add_argument("--with-demo-face", action="store_true", help="Unduh foto contoh dan daftarkan wajah")
    args = parser.parse_args()

    init_db()
    with SessionLocal() as db:
        ensure_admin(db)
        if db.query(Employee).count() > 0:
            print("! Data karyawan sudah ada, seeding dilewati.")
            return
        settings = get_settings(db)
        employees = create_employees(db)
        create_leaves(db, employees, settings)
        create_attendance(db, employees, settings)

    if args.with_demo_face:
        with SessionLocal() as db:
            employees = db.query(Employee).order_by(Employee.id).all()
        enroll_demo_face(employees)

    print("\nSelesai. Jalankan: ./run.sh lalu buka http://localhost:8000")


if __name__ == "__main__":
    main()
