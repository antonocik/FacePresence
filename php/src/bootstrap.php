<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$envFile = APP_ROOT . '/.env';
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

$GLOBALS['config'] = require APP_ROOT . '/config.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = APP_ROOT . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_ROOT . '/src/helpers.php';

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

$sessionName = 'facepresence_session';
$incomingSessionId = $_COOKIE[$sessionName] ?? null;
if ($incomingSessionId !== null && !preg_match('/^[A-Za-z0-9,-]{1,128}$/', (string) $incomingSessionId)) {
    unset($_COOKIE[$sessionName]);
    setcookie($sessionName, '', [
        'expires' => time() - 42000,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

session_name($sessionName);
$savePath = session_save_path();
if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
    session_save_path(sys_get_temp_dir());
}
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => $isHttps,
]);
if (!@session_start()) {
    session_id(bin2hex(random_bytes(16)));
    @session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

try {
    $tzName = setting('timezone', 'Asia/Jakarta');
} catch (Throwable $databaseError) {
    if (PHP_SAPI === 'cli') {
        throw $databaseError;
    }
    http_response_code(500);
    $errorMessage = $databaseError->getMessage();
    require APP_ROOT . '/views/db_error.php';
    exit;
}

try {
    $tz = new DateTimeZone($tzName);
} catch (Throwable) {
    $tz = new DateTimeZone(['Asia/Makassar' => '+08:00', 'Asia/Jayapura' => '+09:00', 'Asia/Singapore' => '+08:00', 'UTC' => '+00:00'][$tzName] ?? '+07:00');
}
date_default_timezone_set($tz->getName());
