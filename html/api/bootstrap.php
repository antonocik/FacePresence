<?php
declare(strict_types=1);

define('HTML_APP_ROOT', dirname(__DIR__));

$envFile = HTML_APP_ROOT . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim(trim($value), "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

$GLOBALS['html_db_config'] = [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'name' => getenv('DB_NAME') ?: 'facepresence_html',
    'user' => getenv('DB_USER') ?: 'facepresence',
    'pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : 'facepresence123',
    'debug' => filter_var(getenv('APP_DEBUG') ?: '0', FILTER_VALIDATE_BOOL),
];

date_default_timezone_set('Asia/Jakarta');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => $isHttps,
]);
session_name('facepresence_html_session');
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg = $GLOBALS['html_db_config'];
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $cfg['host'],
        $cfg['port'],
        $cfg['name']
    );
    $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function json_out(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_body(): array
{
    $raw = (string) file_get_contents('php://input');
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        json_out(['ok' => false, 'message' => 'Body JSON tidak valid.'], 400);
    }
    return $decoded;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf'];
}

function require_csrf(): void
{
    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($token === '' || empty($_SESSION['csrf']) || !hash_equals((string) $_SESSION['csrf'], $token)) {
        json_out(['ok' => false, 'message' => 'Sesi kedaluwarsa. Muat ulang halaman.'], 419);
    }
}

function current_admin(): ?array
{
    $id = (int) ($_SESSION['admin_id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    $row = db()->prepare('SELECT id, username, name FROM admins WHERE id = ?');
    $row->execute([$id]);
    $admin = $row->fetch();
    return $admin === false ? null : $admin;
}

function require_auth(): array
{
    $admin = current_admin();
    if ($admin === null) {
        json_out(['ok' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
    }
    return $admin;
}

function settings_map(): array
{
    $settings = [];
    foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
        $value = json_decode((string) $row['setting_value'], true);
        $settings[$row['setting_key']] = json_last_error() === JSON_ERROR_NONE ? $value : $row['setting_value'];
    }
    return $settings;
}

function local_now(): DateTimeImmutable
{
    $timezone = settings_map()['timezone'] ?? 'Asia/Jakarta';
    try {
        $zone = new DateTimeZone((string) $timezone);
    } catch (Throwable) {
        $zone = new DateTimeZone('Asia/Jakarta');
    }
    return new DateTimeImmutable('now', $zone);
}

function decode_list(?string $json): array
{
    $decoded = json_decode((string) $json, true);
    return is_array($decoded) ? $decoded : [];
}

function employee_payload(array $row, bool $kiosk = false): array
{
    $employee = [
        'id' => (int) $row['id'],
        'code' => $row['employee_code'],
        'name' => $row['full_name'],
        'department' => $row['department'],
        'position' => $row['position'],
        'active' => (bool) $row['is_active'],
        'photo' => $row['photo'],
        'descriptors' => decode_list($row['descriptors'] ?? null),
        'samplePhotos' => decode_list($row['sample_photos'] ?? null),
        'sampleCount' => (int) $row['sample_count'],
        'createdAt' => $row['created_at'],
    ];
    if (!$kiosk) {
        $employee['email'] = $row['email'] ?? '';
        $employee['phone'] = $row['phone'] ?? '';
    }
    return $employee;
}

function attendance_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'employeeId' => (int) $row['employee_id'],
        'date' => $row['date'],
        'checkIn' => $row['check_in'] ?? '',
        'checkOut' => $row['check_out'] ?? '',
        'status' => $row['status'],
        'method' => $row['method'],
        'confidence' => $row['confidence'] === null ? null : (float) $row['confidence'],
        'note' => $row['note'] ?? '',
    ];
}

function leave_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'employeeId' => (int) $row['employee_id'],
        'type' => $row['leave_type'],
        'startDate' => $row['start_date'],
        'endDate' => $row['end_date'],
        'reason' => $row['reason'] ?? '',
        'status' => $row['status'],
        'createdAt' => $row['created_at'],
    ];
}
