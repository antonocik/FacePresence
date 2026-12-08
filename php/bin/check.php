<?php
declare(strict_types=1);

/** Diagnosa lingkungan FacePresence: php bin/check.php */

$env = [
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'facepresence',
    'DB_USER' => 'facepresence',
    'DB_PASS' => 'facepresence123',
    'APP_DATA_DIR' => '',
    'PYTHON_BIN' => DIRECTORY_SEPARATOR === '\\' ? 'python' : 'python3',
];
$envPath = dirname(__DIR__) . '/.env';
if (is_file($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim(trim($value), "\"'");
    }
}

$failed = 0;
$report = static function (string $label, bool $ok, string $detail = '') use (&$failed): void {
    if (!$ok) {
        $failed++;
    }
    echo ($ok ? '✓' : '✗') . ' ' . $label . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
};

echo "FacePresence — pemeriksaan lingkungan\n";
echo str_repeat('-', 46) . PHP_EOL;

$report('PHP ' . PHP_VERSION, version_compare(PHP_VERSION, '8.2.0', '>='), 'butuh >= 8.2');
foreach (['pdo_mysql', 'mbstring', 'session', 'json'] as $extension) {
    $report('Ekstensi ' . $extension, extension_loaded($extension));
}

$storage = $env['APP_DATA_DIR'] !== '' ? $env['APP_DATA_DIR'] : dirname(__DIR__) . '/storage';
$report('Folder storage dapat ditulis', is_dir($storage) && is_writable($storage), $storage);

try {
    $pdo = new PDO(
        "mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_NAME']};charset=utf8mb4",
        $env['DB_USER'],
        $env['DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $tables = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $pdo->quote($env['DB_NAME'])
    )->fetchColumn();
    $report('Koneksi database', true, $env['DB_USER'] . '@' . $env['DB_HOST'] . ':' . $env['DB_PORT'] . '/' . $env['DB_NAME']);
    $report('Tabel database', $tables >= 5, $tables . ' tabel');
    $report('Akun admin', (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0);
    $report('Data karyawan', (int) $pdo->query('SELECT COUNT(*) FROM employees')->fetchColumn() > 0);
} catch (Throwable $exception) {
    $report('Koneksi database', false, $exception->getMessage());
    echo "  → Jalankan: php bin/setup.php\n";
}

$disabledFunctions = array_map('trim', explode(',', (string) ini_get('disable_functions')));
$report(
    'proc_open tersedia',
    function_exists('proc_open') && !in_array('proc_open', $disabledFunctions, true),
    'dibutuhkan untuk memanggil mesin wajah'
);

$python = $env['PYTHON_BIN'] !== '' ? $env['PYTHON_BIN'] : 'python3';
$command = escapeshellarg($python) . ' -c "import cv2, numpy; print(cv2.__version__, hasattr(cv2, \'face\'))" 2>&1';
$output = [];
$exitCode = 0;
exec($command, $output, $exitCode);
$text = trim(implode(' ', $output));
$report('Python + OpenCV', $exitCode === 0 && str_contains($text, 'True'), $text !== '' ? $text : $python);

$model = $storage . '/model.yml';
$report('Model wajah', is_file($model), is_file($model) ? $model : 'belum dilatih (jalankan seed/pendaftaran wajah)');

echo str_repeat('-', 46) . PHP_EOL;
if ($failed === 0) {
    echo "Semua pemeriksaan lolos. Jalankan ./run.sh atau .\\run.ps1\n";
    exit(0);
}

echo $failed . " pemeriksaan gagal. Perbaiki item bertanda ✗ lalu ulangi.\n";
exit(1);
