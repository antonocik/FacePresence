[CmdletBinding()]
param(
    [string]$InstallDir = (Join-Path $env:LOCALAPPDATA 'FacePresence'),
    [int]$Port = 8000,
    [string]$DbName = 'facepresence_html',
    [string]$DbUser = 'facepresence',
    [string]$DbPass = 'facepresence123',
    [string]$RootPass = '',
    [string]$AdminUser = 'admin',
    [string]$AdminPass = 'admin123',
    [switch]$NoDeps,
    [switch]$NoService,
    [switch]$DryRun
)

$ErrorActionPreference = 'Stop'
$PackageRoot = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$SourceDir = Join-Path $PackageRoot 'html'

if (!(Test-Path (Join-Path $SourceDir 'index.html'))) {
    throw "Sumber aplikasi tidak ditemukan di $SourceDir"
}

function Write-Step([string]$Message) {
    Write-Host "• $Message" -ForegroundColor Cyan
}

function Find-Php {
    $command = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($command) { return $command.Source }

    $candidates = @(
        (Join-Path $env:ProgramFiles 'PHP\php.exe'),
        'C:\php\php.exe',
        'C:\xampp\php\php.exe',
        'C:\laragon\bin\php\php.exe'
    )
    foreach ($candidate in $candidates) {
        if (Test-Path $candidate) { return $candidate }
    }

    if (Test-Path $env:ProgramFiles) {
        foreach ($directory in Get-ChildItem -Path $env:ProgramFiles -Directory -Filter 'PHP*' -ErrorAction SilentlyContinue) {
            $found = Get-ChildItem -Path $directory.FullName -Filter 'php.exe' -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
            if ($found) { return $found.FullName }
        }
    }
    return $null
}

function Find-Mysql {
    $command = Get-Command mysql.exe -ErrorAction SilentlyContinue
    if ($command) { return $command.Source }

    $candidates = @(
        'C:\xampp\mysql\bin\mysql.exe',
        'C:\laragon\bin\mysql\mysql.exe'
    )
    foreach ($candidate in $candidates) {
        if (Test-Path $candidate) { return $candidate }
    }

    foreach ($base in @($env:ProgramFiles, ${env:ProgramFiles(x86)})) {
        if (!$base -or !(Test-Path $base)) { continue }
        $found = Get-ChildItem -Path $base -Filter 'mysql.exe' -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($found) { return $found.FullName }
    }
    return $null
}

Write-Host "FacePresence 1.0.0 — installer Windows" -ForegroundColor Green
Write-Host "Install dir : $InstallDir"
Write-Host "URL         : http://localhost:$Port"
Write-Host "Database    : $DbName"
Write-Host ""

Write-Step "Memeriksa PHP..."
$php = Find-Php
if (!$php -and !$NoDeps) {
    $winget = Get-Command winget.exe -ErrorAction SilentlyContinue
    if ($winget) {
        Write-Step "PHP belum ada; mencoba memasang lewat winget..."
        & $winget.Source install --id PHP.PHP --exact --silent --accept-package-agreements --accept-source-agreements
        $php = Find-Php
    }
}
if (!$php) {
    throw "PHP 8.1+ tidak ditemukan. Pasang PHP dari https://windows.php.net/download/ atau gunakan XAMPP/Laragon, lalu jalankan installer lagi."
}

$modules = & $php -m 2>$null
if ($modules -notcontains 'pdo_mysql') {
    throw "Ekstensi pdo_mysql tidak aktif pada $php. Aktifkan extension=pdo_mysql di php.ini atau gunakan XAMPP/Laragon."
}

Write-Step "Memeriksa MySQL/MariaDB..."
$mysql = Find-Mysql
$services = Get-Service -Name 'MariaDB*', 'MySQL*', 'mysql*' -ErrorAction SilentlyContinue
$service = $services | Where-Object { $_.Status -eq 'Running' } | Select-Object -First 1
if (!$service) { $service = $services | Select-Object -First 1 }
if (!$service -and !$NoDeps) {
    $winget = Get-Command winget.exe -ErrorAction SilentlyContinue
    if ($winget) {
        Write-Step "MySQL/MariaDB belum ada; mencoba memasang MariaDB lewat winget..."
        & $winget.Source install --id MariaDB.MariaDB --exact --silent --accept-package-agreements --accept-source-agreements
        $services = Get-Service -Name 'MariaDB*', 'MySQL*', 'mysql*' -ErrorAction SilentlyContinue
        $service = $services | Where-Object { $_.Status -eq 'Running' } | Select-Object -First 1
        if (!$service) { $service = $services | Select-Object -First 1 }
        $mysql = Find-Mysql
    }
}
$dbReachable = Test-NetConnection -ComputerName '127.0.0.1' -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue
if (!$service -and !$dbReachable) {
    throw "MySQL/MariaDB tidak berjalan. Pasang MariaDB/MySQL atau nyalakan MySQL dari XAMPP/Laragon, lalu jalankan installer lagi."
}
if ($service -and $service.Status -ne 'Running') {
    Write-Step "Menyalakan service $($service.Name)..."
    if ($DryRun) {
        Write-Host "+ Start-Service $($service.Name)"
    } else {
        Start-Service $service.Name
    }
}

if (!$mysql) {
    $mysql = Find-Mysql
}
if (!$mysql) {
    Write-Warning "Client mysql.exe tidak ditemukan; setup database tetap dicoba lewat PHP PDO."
}

Write-Step "Menyalin aplikasi..."
if ($DryRun) {
    Write-Host "+ Copy-Item $SourceDir\* $InstallDir -Recurse -Force"
} else {
    New-Item -ItemType Directory -Force -Path $InstallDir | Out-Null
    Copy-Item -Path (Join-Path $SourceDir '*') -Destination $InstallDir -Recurse -Force
}

Write-Step "Membuat database, tabel, dan akun admin..."
$setupArgs = @(
    (Join-Path $InstallDir 'bin\setup.php'),
    "--host=127.0.0.1",
    "--port=3306",
    "--db=$DbName",
    "--app-user=$DbUser",
    "--app-pass=$DbPass",
    "--admin-user=$AdminUser",
    "--admin-pass=$AdminPass"
)
if ($RootPass) { $setupArgs += "--root-pass=$RootPass" }

if ($DryRun) {
    Write-Host "+ & '$php' $($setupArgs -join ' ')"
} else {
    & $php @setupArgs
    if ($LASTEXITCODE -ne 0) {
        throw "Setup database gagal. Jika root MySQL memakai password, jalankan installer dengan -RootPass 'password'."
    }
}

$startScriptPath = Join-Path $InstallDir 'start-facepresence.ps1'
$startScript = @"
`$php = "$php"
`$dir = "$InstallDir"
`$port = $Port
`$running = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue | Where-Object { `$_.CommandLine -like "*php*127.0.0.1:`$port*" }
if (-not `$running) {
    `$router = Join-Path `$dir 'router.php'
    `$arguments = '-S "127.0.0.1:{0}" -t "{1}" "{2}"' -f `$port, `$dir, `$router
    Start-Process -FilePath `$php -ArgumentList `$arguments -WorkingDirectory `$dir -WindowStyle Hidden
    Start-Sleep -Seconds 2
}
Start-Process "http://localhost:`$port"
"@

$batPath = Join-Path $InstallDir 'Start FacePresence.bat'
$batContent = @"
@echo off
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0start-facepresence.ps1"
"@

if ($DryRun) {
    Write-Host "+ tulis $startScriptPath dan $batPath"
} else {
    Set-Content -Path $startScriptPath -Value $startScript -Encoding UTF8
    Set-Content -Path $batPath -Value $batContent -Encoding ASCII
}

Write-Step "Membuat shortcut..."
if (!$DryRun) {
    try {
        $desktop = [Environment]::GetFolderPath('Desktop')
        $shell = New-Object -ComObject WScript.Shell
        $shortcut = $shell.CreateShortcut((Join-Path $desktop 'FacePresence.lnk'))
        $shortcut.TargetPath = $batPath
        $shortcut.WorkingDirectory = $InstallDir
        $shortcut.Description = 'FacePresence — Face Attendance'
        $shortcut.Save()

        $startMenu = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs'
        New-Item -ItemType Directory -Force -Path (Join-Path $startMenu 'FacePresence') | Out-Null
        $menuShortcut = $shell.CreateShortcut((Join-Path $startMenu 'FacePresence\FacePresence.lnk'))
        $menuShortcut.TargetPath = $batPath
        $menuShortcut.WorkingDirectory = $InstallDir
        $menuShortcut.Save()
    } catch {
        Write-Warning "Shortcut tidak dapat dibuat: $($_.Exception.Message)"
    }
}

if (!$NoService) {
    Write-Step "Menjalankan FacePresence..."
    if ($DryRun) {
        Write-Host "+ Start-Process powershell -File $startScriptPath"
    } else {
        Start-Process -FilePath 'powershell.exe' -ArgumentList @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $startScriptPath) -WindowStyle Hidden
    }
}

Write-Host ""
Write-Host "✓ Instalasi selesai." -ForegroundColor Green
Write-Host "  Buka   : http://localhost:$Port"
Write-Host "  Login  : $AdminUser / $AdminPass"
Write-Host "  Folder : $InstallDir"
Write-Host "  Ubah password default melalui menu Pengaturan."
