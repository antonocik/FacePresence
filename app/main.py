"""Entry point aplikasi FacePresence."""

from __future__ import annotations

import os
import secrets
from contextlib import asynccontextmanager
from pathlib import Path

from fastapi import FastAPI, Request
from fastapi.responses import JSONResponse, RedirectResponse
from fastapi.staticfiles import StaticFiles
from starlette.exceptions import HTTPException as StarletteHTTPException
from starlette.middleware.sessions import SessionMiddleware

from . import __version__
from .db import DATA_DIR, FACES_DIR, MODEL_PATH, PHOTOS_DIR, SessionLocal, init_db
from .face_engine import FaceEngine
from .models import Admin
from .routers import attendance, auth, dashboard, employees, kiosk, leave, reports, settings as settings_router
from .security import hash_password
from .templating import templates

STATIC_DIR = Path(__file__).resolve().parent / "static"


def _secret_key() -> str:
    env = os.getenv("SECRET_KEY")
    if env:
        return env
    key_file = DATA_DIR / "secret.key"
    if key_file.exists():
        return key_file.read_text().strip()
    key = secrets.token_urlsafe(48)
    key_file.write_text(key)
    return key


def _bootstrap() -> None:
    init_db()
    with SessionLocal() as db:
        if db.query(Admin).first() is None:
            username = os.getenv("ADMIN_USERNAME", "admin")
            password = os.getenv("ADMIN_PASSWORD", "admin123")
            db.add(Admin(username=username, password_hash=hash_password(password), name="Administrator"))
            db.commit()


@asynccontextmanager
async def lifespan(app: FastAPI):
    _bootstrap()
    app.state.face_engine = FaceEngine(FACES_DIR, PHOTOS_DIR, MODEL_PATH)
    yield


app = FastAPI(
    title="FacePresence API",
    description="Aplikasi absensi karyawan dengan pengenalan wajah (OpenCV LBPH).",
    version=__version__,
    lifespan=lifespan,
)

app.add_middleware(
    SessionMiddleware,
    secret_key=_secret_key(),
    session_cookie="facepresence_session",
    max_age=60 * 60 * 12,
    same_site="lax",
    https_only=False,
)

app.mount("/static", StaticFiles(directory=str(STATIC_DIR)), name="static")

app.include_router(auth.router)
app.include_router(dashboard.router)
app.include_router(employees.router)
app.include_router(kiosk.router)
app.include_router(attendance.router)
app.include_router(leave.router)
app.include_router(reports.router)
app.include_router(settings_router.router)


@app.get("/health")
def health():
    return {"status": "ok", "app": "FacePresence", "version": __version__}


@app.exception_handler(StarletteHTTPException)
async def http_exception_handler(request: Request, exc: StarletteHTTPException):
    location = (exc.headers or {}).get("Location")
    if location and exc.status_code in (301, 302, 303, 307, 308):
        return RedirectResponse(location, status_code=exc.status_code)
    if request.url.path.startswith("/api/"):
        return JSONResponse({"ok": False, "error": exc.detail}, status_code=exc.status_code)
    message = "Halaman tidak ditemukan." if exc.status_code == 404 else str(exc.detail)
    return templates.TemplateResponse(
        request,
        "error.html",
        {"request": request, "code": exc.status_code, "message": message},
        status_code=exc.status_code,
    )
