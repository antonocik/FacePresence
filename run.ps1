param(
    [int]$Port = 8000,
    [string]$BindHost = "0.0.0.0"
)

$ErrorActionPreference = "Stop"
Set-Location -Path $PSScriptRoot

Write-Host "FacePresence berjalan di http://localhost:$Port" -ForegroundColor Cyan
python -m uvicorn app.main:app --host $BindHost --port $Port --proxy-headers
