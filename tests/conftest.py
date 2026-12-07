"""Konfigurasi test: data directory terisolasi dan secret key tetap."""

from __future__ import annotations

import os
import tempfile

os.environ.setdefault("ATTENDANCE_DATA_DIR", tempfile.mkdtemp(prefix="facepresence-test-"))
os.environ.setdefault("SECRET_KEY", "test-secret-key-facepresence")
os.environ.setdefault("ADMIN_USERNAME", "admin")
os.environ.setdefault("ADMIN_PASSWORD", "admin123")
