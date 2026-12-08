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
$LogPath = Join-Path $env:TEMP 'facepresence-install.log'
try { Start-Transcript -Path $LogPath -Force | Out-Null } catch { $LogPath = $null }

trap {
    $message = $_.Exception.Message
    Write-Host ""
    Write-Host "✗ Instalasi gagal: $message" -ForegroundColor Red
    if ($LogPath) { Write-Host "  Log lengkap: $LogPath" -ForegroundColor Yellow }
    try { Stop-Transcript | Out-Null } catch {}
    exit 1
}

$PackageRoot = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$SourceDir = Join-Path $PackageRoot 'html'

if (!(Test-Path (Join-Path $SourceDir 'index.html'))) {
    throw "Sumber aplikasi tidak ditemukan di $SourceDir"
}

function Write-Step([string]$Message) {
    Write-Host "• $Message" -ForegroundColor Cyan
}

function Test-DbPort {
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $async = $client.BeginConnect('127.0.0.1', 3306, $null, $null)
        if (!$async.AsyncWaitHandle.WaitOne(1000)) { return $false }
        $client.EndConnect($async)
        return $true
    } catch {
        return $false
    } finally {
        $client.Close()
    }
}

function Find-Php {
    $command = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($command) { return $command.Source }

    $candidates = @(
        (Join-Path $env:ProgramFiles 'PHP\php.exe'),
        'C:\php\php.exe',
        'C:\xampp\php\php.exe',
        'C:\laragon\bin\php\php.exe',
        'C:\ProgramData\chocolatey\bin\php.exe'
    )
    foreach ($candidate in $candidates) {
        if (Test-Path $candidate) { return $candidate }
    }

    $patterns = @(
        (Join-Path $env:ProgramFiles 'PHP\*\php.exe'),
        'C:\xampp\php\php.exe',
        'C:\laragon\bin\php\*\php.exe',
        'C:\tools\php*\php.exe',
        'C:\ProgramData\chocolatey\bin\php.exe',
        (Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages\*\php.exe')
    )
    foreach ($pattern in $patterns) {
        $found = Get-ChildItem -Path $pattern -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($found) { return $found.FullName }
    }

    $where = Get-Command where.exe -ErrorAction SilentlyContinue
    if ($where) {
        $found = & $where.Source php.exe 2>$null | Select-Object -First 1
        if ($found -and (Test-Path $found)) { return $found }
    }
    return $null
}

function Find-Mysql {
    $command = Get-Command mysql.exe -ErrorAction SilentlyContinue
    if ($command) { return $command.Source }

    $candidates = @(
        'C:\xampp\mysql\bin\mysql.exe',
        'C:\laragon\bin\mysql\mysql.exe',
        'C:\ProgramData\chocolatey\bin\mysql.exe'
    )
    foreach ($candidate in $candidates) {
        if (Test-Path $candidate) { return $candidate }
    }

    $patterns = @(
        'C:\xampp\mysql\bin\mysql.exe',
        'C:\laragon\bin\mysql\*\bin\mysql.exe',
        'C:\Program Files\MariaDB*\bin\mysql.exe',
        'C:\Program Files\MariaDB*\bin\mariadb.exe',
        'C:\Program Files\MySQL\MySQL Server*\bin\mysql.exe',
        'C:\ProgramData\chocolatey\bin\mysql.exe',
        (Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages\*\bin\mysql.exe')
    )
    foreach ($pattern in $patterns) {
        $found = Get-ChildItem -Path $pattern -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($found) { return $found.FullName }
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

$isAdmin = ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (!$isAdmin) {
    Write-Warning "Installer berjalan tanpa hak Administrator. Pemasangan PHP/MariaDB dan menyalakan service MySQL mungkin gagal; jalankan sebagai Administrator jika perlu."
}

Write-Step "Memeriksa PHP..."
$php = Find-Php
if (!$php -and !$NoDeps) {
    $winget = Get-Command winget.exe -ErrorAction SilentlyContinue
    if ($winget) {
        foreach ($package in @('PHP.PHP.8.4', 'PHP.PHP.8.3', 'PHP.PHP.8.2')) {
            Write-Step "PHP belum ada; mencoba memasang $package lewat winget..."
            & $winget.Source install --id $package --exact --silent --accept-package-agreements --accept-source-agreements
            if ($LASTEXITCODE -eq 0) { break }
        }
        $php = Find-Php
    }
}
if (!$php) {
    throw "PHP 8.1+ tidak ditemukan. Pasang PHP dari https://windows.php.net/download/ atau gunakan XAMPP/Laragon, lalu jalankan installer lagi."
}

$phpVersion = (& $php -r 'echo PHP_VERSION;' 2>$null | Select-Object -First 1)
if ($phpVersion -and ([version]$phpVersion -lt [version]'8.1.0')) {
    throw "PHP $phpVersion terlalu lama. FacePresence membutuhkan PHP 8.1+."
}
Write-Host "  PHP: $php ($phpVersion)"

$modules = & $php -m 2>$null
if ($modules -notcontains 'pdo_mysql') {
    throw "Ekstensi pdo_mysql tidak aktif pada $php. Aktifkan extension=pdo_mysql di php.ini atau gunakan XAMPP/Laragon."
}

Write-Step "Memeriksa MySQL/MariaDB..."
$dbReachable = Test-DbPort
$mysql = Find-Mysql
$services = Get-Service -Name 'MariaDB*', 'MySQL*', 'mysql*' -ErrorAction SilentlyContinue
$service = $services | Where-Object { $_.Status -eq 'Running' } | Select-Object -First 1
if (!$service) { $service = $services | Select-Object -First 1 }

if (!$dbReachable -and !$service -and !$NoDeps) {
    $winget = Get-Command winget.exe -ErrorAction SilentlyContinue
    if ($winget) {
        Write-Step "MySQL/MariaDB belum ada; memasang MariaDB lewat winget..."
        & $winget.Source install --id MariaDB.Server --exact --silent --scope machine --accept-package-agreements --accept-source-agreements
        if ($LASTEXITCODE -ne 0) {
            Write-Warning "winget gagal memasang MariaDB (exit $LASTEXITCODE). Mencoba mendeteksi instalasi yang sudah ada..."
        }
        for ($attempt = 1; $attempt -le 30; $attempt++) {
            $services = Get-Service -Name 'MariaDB*', 'MySQL*', 'mysql*' -ErrorAction SilentlyContinue
            $service = $services | Where-Object { $_.Status -eq 'Running' } | Select-Object -First 1
            if (!$service) { $service = $services | Select-Object -First 1 }
            $dbReachable = Test-DbPort
            if ($dbReachable) { break }
            Start-Sleep -Seconds 2
        }
        $mysql = Find-Mysql
    } else {
        Write-Warning "winget tidak tersedia; pasang MariaDB/MySQL secara manual."
    }
}

if (!$dbReachable -and $service -and $service.Status -ne 'Running') {
    Write-Step "Menyalakan service $($service.Name)..."
    if ($DryRun) {
        Write-Host "+ Start-Service $($service.Name)"
    } else {
        try {
            Start-Service $service.Name
        } catch {
            throw "Tidak dapat menyalakan service '$($service.Name)'. Jalankan installer sebagai Administrator, atau nyalakan MySQL dari XAMPP/Laragon."
        }
        for ($attempt = 1; $attempt -le 15; $attempt++) {
            if (Test-DbPort) { $dbReachable = $true; break }
            Start-Sleep -Seconds 1
        }
    }
}

if (!$dbReachable) {
    throw "MySQL/MariaDB tidak berjalan di port 3306. Pasang MariaDB dari https://mariadb.org/download/ atau nyalakan MySQL dari XAMPP/Laragon, lalu jalankan installer lagi."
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
    $setupOutput = & $php @setupArgs 2>&1
    $setupOutput | ForEach-Object { Write-Host $_ }
    $setupCode = $LASTEXITCODE

    if ($setupCode -ne 0 -and !$RootPass -and [Environment]::UserInteractive) {
        $setupText = ($setupOutput -join "`n")
        if ($setupText -match 'Access denied|1045') {
            Write-Warning "MySQL menolak login root tanpa password."
            $secure = Read-Host "Masukkan password root MySQL (kosongkan jika tidak ada)" -AsSecureString
            $bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
            try {
                $plain = [Runtime.InteropServices.Marshal]::PtrToStringAuto($bstr)
            } finally {
                [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
            }
            if ($plain) {
                $setupArgs += "--root-pass=$plain"
                $setupOutput = & $php @setupArgs 2>&1
                $setupOutput | ForEach-Object { Write-Host $_ }
                $setupCode = $LASTEXITCODE
            }
        }
    }

    if ($setupCode -ne 0) {
        throw "Setup database gagal. Periksa pesan di atas. Jika root MySQL memakai password, jalankan installer dengan -RootPass 'password'."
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
if ($LogPath) { Write-Host "  Log    : $LogPath" }
try { Stop-Transcript | Out-Null } catch {}
