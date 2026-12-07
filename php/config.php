<?php
declare(strict_types=1);

return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'facepresence',
        'user' => getenv('DB_USER') ?: 'facepresence',
        'pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : 'facepresence123',
    ],
    'data_dir' => getenv('APP_DATA_DIR') ?: __DIR__ . '/storage',
    'python' => getenv('PYTHON_BIN') ?: (DIRECTORY_SEPARATOR === '\\' ? 'python' : 'python3'),
    'debug' => filter_var(getenv('APP_DEBUG') ?: '0', FILTER_VALIDATE_BOOL),
];
