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
$staticRoots = [
    '/assets/' => realpath(__DIR__ . '/assets'),
    '/downloads/' => realpath(__DIR__ . '/downloads'),
];
if (!str_contains($decodedPath, '..')) {
    if ($decodedPath === '/downloads' || $decodedPath === '/downloads/') {
        $index = __DIR__ . '/downloads/index.html';
        if (is_file($index)) {
            header('Content-Type: text/html; charset=utf-8');
            readfile($index);
            return true;
        }
    }
    if (in_array($decodedPath, ['/index.html', '/favicon.ico'], true)) {
        $file = realpath(__DIR__ . $decodedPath);
        if ($file !== false && is_file($file)) {
            return false;
        }
    }
    foreach ($staticRoots as $prefix => $root) {
        if (!str_starts_with($decodedPath, $prefix)) {
            continue;
        }
        $file = realpath(__DIR__ . $decodedPath);
        if (
            $file !== false
            && $root !== false
            && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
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
