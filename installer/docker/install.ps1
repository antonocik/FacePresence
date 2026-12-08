[CmdletBinding()]
param(
    [int]$AppPort = 8080
)

$ErrorActionPreference = 'Stop'
$PackageRoot = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$ComposeFile = Join-Path $PackageRoot 'installer\docker\docker-compose.yml'

if (!(Get-Command docker.exe -ErrorAction SilentlyContinue)) {
    throw "Docker belum terpasang. Pasang Docker Desktop dari https://www.docker.com/products/docker-desktop/"
}

$composeCommand = 'docker'
$composePrefix = @('compose')
& docker compose version *> $null
if ($LASTEXITCODE -ne 0) {
    if (Get-Command docker-compose.exe -ErrorAction SilentlyContinue) {
        $composeCommand = 'docker-compose'
        $composePrefix = @()
    } else {
        throw "Docker Compose tidak ditemukan."
    }
}

$env:APP_PORT = "$AppPort"
Set-Location $PackageRoot
Write-Host "• Membangun dan menjalankan FacePresence (Docker)..." -ForegroundColor Cyan
$composeArgs = $composePrefix + @('-f', $ComposeFile, 'up', '-d', '--build')
& $composeCommand @composeArgs
if ($LASTEXITCODE -ne 0) { throw "docker compose gagal." }

$url = "http://localhost:$AppPort"
Write-Host "• Menunggu aplikasi siap..."
for ($i = 0; $i -lt 30; $i++) {
    try {
        Invoke-WebRequest -Uri "$url/api/health" -UseBasicParsing -TimeoutSec 3 | Out-Null
        break
    } catch {
        Start-Sleep -Seconds 2
    }
}

Write-Host ""
Write-Host "✓ FacePresence berjalan di $url" -ForegroundColor Green
Write-Host "  Login: admin / admin123"
Write-Host "  Hentikan: docker compose -f `"$ComposeFile`" down"
Write-Host "  Hapus database: docker compose -f `"$ComposeFile`" down -v"
Start-Process $url
