param(
    [int]$Port = 8000
)

$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

Write-Host "FacePresence (PHP) berjalan di http://localhost:$Port"
php -S "0.0.0.0:$Port" -t public public/router.php
