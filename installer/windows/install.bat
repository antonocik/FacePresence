@echo off
setlocal
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0install.ps1" %*
set EXITCODE=%ERRORLEVEL%
if not "%EXITCODE%"=="0" (
    echo.
    echo Instalasi gagal.
    echo Log lengkap: %TEMP%\facepresence-install.log
    echo Tekan tombol apa saja untuk menutup.
    pause >nul
)
exit /b %EXITCODE%
