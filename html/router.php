<?php
declare(strict_types=1);

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/api' || str_starts_with($path, '/api/')) {
    require __DIR__ . '/api/index.php';
    return true;
}

if ($path === '/' || $path === '/index.html') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    return true;
}

$decodedPath = rawurldecode($path);
$assetsRoot = realpath(__DIR__ . '/assets');
if (!str_contains($decodedPath, '..')) {
    if (in_array($decodedPath, ['/index.html', '/favicon.ico'], true)) {
        $file = realpath(__DIR__ . $decodedPath);
        if ($file !== false && is_file($file)) {
            return false;
        }
    } elseif (str_starts_with($decodedPath, '/assets/')) {
        $file = realpath(__DIR__ . $decodedPath);
        if (
            $file !== false
            && $assetsRoot !== false
            && str_starts_with($file, $assetsRoot . DIRECTORY_SEPARATOR)
            && is_file($file)
        ) {
            return false;
        }
    }
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Halaman tidak ditemukan.';
return true;
