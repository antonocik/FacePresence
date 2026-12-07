<?php
declare(strict_types=1);

const APP_NAME = 'FacePresence';

const STATUS_LABELS = [
    'hadir' => 'Hadir',
    'terlambat' => 'Terlambat',
    'izin' => 'Izin',
    'sakit' => 'Sakit',
    'cuti' => 'Cuti',
    'alpha' => 'Alpha',
];

const LEAVE_TYPES = ['izin', 'sakit', 'cuti'];

const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const HARI_SINGKAT = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BULAN_SINGKAT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const WORK_DAY_NAMES = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

const DEFAULT_SETTINGS = [
    'company_name' => 'PT Nusantara Digital',
    'work_start' => '08:00',
    'work_end' => '17:00',
    'late_tolerance' => '10',
    'work_days' => '1,2,3,4,5',
    'recognition_threshold' => '60',
    'timezone' => 'Asia/Jakarta',
    'kiosk_message' => 'Hadapkan wajah Anda ke kamera untuk absen',
];

function config(?string $key = null, $default = null)
{
    $cfg = $GLOBALS['config'] ?? [];
    if ($key === null) {
        return $cfg;
    }
    return $cfg[$key] ?? $default;
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url, int $status = 303): never
{
    header('Location: ' . $url, true, $status);
    exit;
}

function json_out($data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return $path === '/' ? '/' : rtrim($path, '/');
}

function render(string $view, array $viewData = [], ?string $layout = 'layout'): void
{
    $viewData += [
        'app_settings' => settings_all(),
        'admin' => \App\Auth::user(),
        'flashes' => flashes(),
        'path' => current_path(),
    ];
    $viewData['pageTitle'] = $viewData['pageTitle'] ?? 'Dashboard';
    extract($viewData, EXTR_SKIP);

    ob_start();
    require APP_ROOT . '/views/' . $view . '.php';
    $content = ob_get_clean();

    if ($layout === null) {
        echo $content;
        return;
    }
    require APP_ROOT . '/views/' . $layout . '.php';
}

function flash(string $message, string $category = 'success'): void
{
    $_SESSION['_flashes'] ??= [];
    $_SESSION['_flashes'][] = ['message' => $message, 'category' => $category];
}

function flashes(): array
{
    $items = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $items;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        http_response_code(419);
        echo '<h1>419 Sesi kedaluwarsa</h1><p>Muat ulang halaman lalu coba lagi.</p>';
        exit;
    }
}

function settings_all(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $values = DEFAULT_SETTINGS;
    foreach (\App\Database::all('SELECT setting_key, setting_value FROM settings') as $row) {
        $values[$row['setting_key']] = (string) $row['setting_value'];
    }
    return $cache = $values;
}

function setting(string $key, ?string $default = null): string
{
    $values = settings_all();
    return $values[$key] ?? $default ?? '';
}

function save_settings(array $data): void
{
    $stmt = \App\Database::pdo()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    foreach ($data as $key => $value) {
        $stmt->execute([$key, (string) $value]);
    }
}

function app_timezone(): DateTimeZone
{
    static $tz = null;
    if ($tz !== null) {
        return $tz;
    }
    $name = setting('timezone', 'Asia/Jakarta');
    try {
        return $tz = new DateTimeZone($name);
    } catch (Throwable) {
        $offsets = [
            'Asia/Jakarta' => '+07:00',
            'Asia/Makassar' => '+08:00',
            'Asia/Jayapura' => '+09:00',
            'Asia/Singapore' => '+08:00',
            'UTC' => '+00:00',
        ];
        return $tz = new DateTimeZone($offsets[$name] ?? '+07:00');
    }
}

function now_local(): DateTimeImmutable
{
    return new DateTimeImmutable('now', app_timezone());
}

function today_local(): string
{
    return now_local()->format('Y-m-d');
}

function tanggal($value, bool $withDay = true): string
{
    if (!$value) {
        return '-';
    }
    $d = $value instanceof DateTimeInterface ? $value : new DateTimeImmutable((string) $value, app_timezone());
    $text = $d->format('j') . ' ' . BULAN[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
    return $withDay ? HARI[(int) $d->format('N') - 1] . ', ' . $text : $text;
}

function tanggal_singkat($value): string
{
    if (!$value) {
        return '-';
    }
    $d = $value instanceof DateTimeInterface ? $value : new DateTimeImmutable((string) $value, app_timezone());
    return sprintf('%02d %s %s', (int) $d->format('j'), BULAN_SINGKAT[(int) $d->format('n') - 1], $d->format('Y'));
}

function jam($value, bool $withSeconds = false): string
{
    if (!$value) {
        return '-';
    }
    $d = $value instanceof DateTimeInterface ? $value : new DateTimeImmutable((string) $value, app_timezone());
    return $d->format($withSeconds ? 'H:i:s' : 'H:i');
}

function durasi($seconds): string
{
    if (!$seconds) {
        return '-';
    }
    $minutes = intdiv((int) $seconds, 60);
    return intdiv($minutes, 60) . 'j ' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT) . 'm';
}

function status_label(?string $status): string
{
    return STATUS_LABELS[$status ?? ''] ?? ucfirst((string) $status);
}

function method_label(?string $method): string
{
    return match ($method) {
        'face' => 'Wajah',
        'manual' => 'Manual',
        'leave' => 'Izin',
        default => ucfirst((string) $method),
    };
}

function initials(?string $name): string
{
    $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
    $parts = array_values(array_filter($parts, static fn ($p) => $p !== ''));
    if ($parts === []) {
        return '?';
    }
    if (count($parts) === 1) {
        return mb_strtoupper(mb_substr($parts[0], 0, 2));
    }
    return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
}

function parse_time(string $value, string $fallback = '08:00'): array
{
    if (preg_match('/^(\d{1,2}):(\d{2})/', trim($value), $m)) {
        $hour = (int) $m[1];
        $minute = (int) $m[2];
        if ($hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59) {
            return [$hour, $minute];
        }
    }
    [$hour, $minute] = array_map('intval', explode(':', $fallback));
    return [$hour, $minute];
}

function parse_work_days(string $value): array
{
    $days = [];
    foreach (explode(',', str_replace(' ', '', $value)) as $part) {
        if ($part !== '' && ctype_digit($part) && (int) $part >= 1 && (int) $part <= 7) {
            $days[] = (int) $part;
        }
    }
    return $days === [] ? [1, 2, 3, 4, 5] : array_values(array_unique($days));
}

function work_seconds_setting(array $settings): int
{
    [$sh, $sm] = parse_time($settings['work_start'] ?? '08:00');
    [$eh, $em] = parse_time($settings['work_end'] ?? '17:00');
    $seconds = ($eh * 3600 + $em * 60) - ($sh * 3600 + $sm * 60);
    return $seconds > 0 ? $seconds : 9 * 3600;
}
