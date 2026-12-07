@echo off
setlocal
cd /d "%~dp0"

where php >nul 2>nul
if errorlevel 1 (
    echo PHP tidak ditemukan di PATH.
    echo Tambahkan folder PHP ke PATH, misalnya C:\xampp\php
    pause
    exit /b 1
)

if "%PORT%"=="" set "PORT=8000"

echo FacePresence (PHP) berjalan di http://localhost:%PORT%
php -S 0.0.0.0:%PORT% -t public public\router.php
