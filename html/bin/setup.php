<?php
declare(strict_types=1);

/**
 * Setup database MySQL untuk versi HTML + MySQL.
 *
 * Contoh:
 *   php bin/setup.php
 *   php bin/setup.php --root-pass=rahasia
 *   sudo php bin/setup.php --host=localhost
 */

$args = [];
foreach (array_slice($argv ?? [], 1) as $argument) {
    if (!str_starts_with($argument, '--')) {
        continue;
    }
    $parts = explode('=', substr($argument, 2), 2);
    $args[$parts[0]] = $parts[1] ?? '1';
}

$host = $args['host'] ?? (getenv('DB_ROOT_HOST') ?: '127.0.0.1');
$port = $args['port'] ?? (getenv('DB_ROOT_PORT') ?: '3306');
$rootUser = $args['root-user'] ?? (getenv('DB_ROOT_USER') ?: 'root');
$rootPass = array_key_exists('root-pass', $args)
    ? $args['root-pass']
    : (getenv('DB_ROOT_PASS') !== false ? (string) getenv('DB_ROOT_PASS') : '');
$dbName = $args['db'] ?? 'facepresence_html';
$appUser = $args['app-user'] ?? 'facepresence';
$appPass = array_key_exists('app-pass', $args) ? $args['app-pass'] : 'facepresence123';
$adminUser = $args['admin-user'] ?? 'admin';
$adminPass = array_key_exists('admin-pass', $args) ? $args['admin-pass'] : 'admin123';
$adminName = $args['admin-name'] ?? 'Administrator';

if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName) || !preg_match('/^[A-Za-z0-9_]+$/', $appUser)) {
    fwrite(STDERR, "Nama database/user hanya boleh huruf, angka, dan garis bawah.\n");
    exit(1);
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $root = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $rootUser, $rootPass, $options);
} catch (PDOException $exception) {
    fwrite(STDERR, "✗ Gagal terhubung ke MySQL sebagai '{$rootUser}': " . $exception->getMessage() . "\n");
    fwrite(STDERR, "  Pastikan MySQL berjalan di port {$port}.\n");
    fwrite(STDERR, "  Jika root memakai password: php bin/setup.php --root-pass=PASSWORD\n");
    exit(1);
}

$root->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
foreach (['localhost', '127.0.0.1', '%'] as $userHost) {
    $account = "'" . $appUser . "'@'" . $userHost . "'";
    $root->exec("CREATE USER IF NOT EXISTS {$account} IDENTIFIED BY " . $root->quote($appPass));
    $root->exec("ALTER USER {$account} IDENTIFIED BY " . $root->quote($appPass));
    $root->exec("GRANT ALL PRIVILEGES ON `{$dbName}`.* TO {$account}");
}
$root->exec('FLUSH PRIVILEGES');
echo "✓ Database '{$dbName}' dan user '{$appUser}' siap\n";

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
    $appUser,
    $appPass,
    $options
);

$schemaFile = dirname(__DIR__) . '/database/schema.sql';
$schema = (string) file_get_contents($schemaFile);
foreach (explode(';', $schema) as $statement) {
    $statement = trim($statement);
    if ($statement !== '') {
        $pdo->exec($statement);
    }
}
echo "✓ Tabel database dibuat/diperbarui\n";

$existing = (int) $pdo->query("SELECT COUNT(*) FROM admins WHERE username = " . $pdo->quote($adminUser))->fetchColumn();
if ($existing === 0) {
    $insert = $pdo->prepare('INSERT INTO admins (username, password_hash, name) VALUES (?, ?, ?)');
    $insert->execute([$adminUser, password_hash($adminPass, PASSWORD_DEFAULT), $adminName]);
    echo "✓ Akun admin dibuat ({$adminUser} / {$adminPass})\n";
} else {
    echo "• Akun admin '{$adminUser}' sudah ada (password tidak diubah)\n";
}

$envPath = dirname(__DIR__) . '/.env';
$envTemplate = is_file($envPath)
    ? (string) file_get_contents($envPath)
    : (string) file_get_contents(dirname(__DIR__) . '/.env.example');
foreach ([
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => $port,
    'DB_NAME' => $dbName,
    'DB_USER' => $appUser,
    'DB_PASS' => $appPass,
] as $key => $value) {
    if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $envTemplate)) {
        $envTemplate = (string) preg_replace('/^' . preg_quote($key, '/') . '=.*$/m', $key . '=' . $value, $envTemplate);
    } else {
        $envTemplate .= "\n{$key}={$value}";
    }
}
file_put_contents($envPath, $envTemplate);
echo "✓ File .env diperbarui\n";
echo "\nJalankan: php -S 0.0.0.0:8000 -t . router.php\n";
echo "Buka: http://localhost:8000\n";
