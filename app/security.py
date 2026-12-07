"""Hashing password, session admin, dan proteksi route."""

from __future__ import annotations

import hashlib
import hmac
import os

from fastapi import Depends, HTTPException, Request, status
from sqlalchemy.orm import Session

from .db import get_db
from .models import Admin

_ITERATIONS = 210_000


def hash_password(password: str) -> str:
    salt = os.urandom(16)
    digest = hashlib.pbkdf2_hmac("sha256", password.encode("utf-8"), salt, _ITERATIONS)
    return f"pbkdf2_sha256${_ITERATIONS}${salt.hex()}${digest.hex()}"


def verify_password(password: str, stored: str) -> bool:
    try:
        algo, iterations, salt_hex, digest_hex = stored.split("$")
        if algo != "pbkdf2_sha256":
            return False
        digest = hashlib.pbkdf2_hmac(
            "sha256", password.encode("utf-8"), bytes.fromhex(salt_hex), int(iterations)
        )
        return hmac.compare_digest(digest.hex(), digest_hex)
    except (ValueError, TypeError):
        return False


def _redirect_to_login() -> HTTPException:
    return HTTPException(
        status_code=status.HTTP_303_SEE_OTHER,
        detail="Silakan login terlebih dahulu.",
        headers={"Location": "/login"},
    )


def require_admin(request: Request, db: Session = Depends(get_db)) -> Admin:
    admin_id = request.session.get("admin_id")
    if not admin_id:
        raise _redirect_to_login()
    admin = db.get(Admin, admin_id)
    if admin is None:
        request.session.clear()
        raise _redirect_to_login()
    return admin


def optional_admin(request: Request, db: Session = Depends(get_db)) -> Admin | None:
    admin_id = request.session.get("admin_id")
    return db.get(Admin, admin_id) if admin_id else None


def flash(request: Request, message: str, category: str = "success") -> None:
    items = request.session.setdefault("_flashes", [])
    items.append({"message": message, "category": category})
    request.session["_flashes"] = items
