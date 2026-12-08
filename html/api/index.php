<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$uriPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$apiPos = strpos($uriPath, '/api');
$path = $apiPos === false ? '/' : substr($uriPath, $apiPos + 4);
if ($path === '' || $path === false) {
    $path = '/';
}

try {
    if ($path === '/health' && $method === 'GET') {
        db()->query('SELECT 1');
        $cfg = $GLOBALS['html_db_config'];
        json_out([
            'ok' => true,
            'app' => 'FacePresence HTML',
            'database' => 'mysql',
            'database_host' => $cfg['host'],
            'database_port' => (int) $cfg['port'],
            'database_name' => $cfg['name'],
        ]);
    }

    if ($path === '/session' && $method === 'GET') {
        $admin = current_admin();
        json_out([
            'ok' => true,
            'authenticated' => $admin !== null,
            'admin' => $admin === null ? null : [
                'username' => $admin['username'],
                'name' => $admin['name'],
            ],
            'csrf' => $admin === null ? null : csrf_token(),
        ]);
    }

    if ($path === '/login' && $method === 'POST') {
        $body = json_body();
        $username = trim((string) ($body['username'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        if ($username === '' || $password === '') {
            json_out(['ok' => false, 'message' => 'Username dan password wajib diisi.'], 400);
        }
        $stmt = db()->prepare('SELECT id, username, password_hash, name FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin === false || !password_verify($password, (string) $admin['password_hash'])) {
            json_out(['ok' => false, 'message' => 'Username atau password salah.'], 401);
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $token = csrf_token();
        json_out([
            'ok' => true,
            'admin' => ['username' => $admin['username'], 'name' => $admin['name']],
            'csrf' => $token,
        ]);
    }

    if ($path === '/logout' && $method === 'POST') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        json_out(['ok' => true]);
    }

    if ($path === '/state' && $method === 'GET') {
        $admin = require_auth();
        $employees = db()->query('SELECT * FROM employees ORDER BY id')->fetchAll();
        $attendances = db()->query('SELECT * FROM attendances ORDER BY date, id')->fetchAll();
        $leaves = db()->query('SELECT * FROM leave_requests ORDER BY id')->fetchAll();
        $meta = [];
        foreach (db()->query('SELECT meta_key, meta_value FROM app_meta') as $row) {
            $meta[$row['meta_key']] = $row['meta_value'];
        }
        $state = [
            'version' => 1,
            'settings' => settings_map(),
            'admin' => ['username' => $admin['username'], 'name' => $admin['name']],
            'employees' => array_map('employee_payload', $employees),
            'attendances' => array_map('attendance_payload', $attendances),
            'leaves' => array_map('leave_payload', $leaves),
            'meta' => [
                'createdAt' => $meta['createdAt'] ?? date('c'),
                'updatedAt' => $meta['updatedAt'] ?? date('c'),
                'seeded' => ($meta['seeded'] ?? '0') === '1',
            ],
        ];
        $empty = count($employees) === 0 && empty($meta['seeded']);
        json_out(['ok' => true, 'empty' => $empty, 'state' => $state]);
    }

    if ($path === '/state' && $method === 'POST') {
        require_auth();
        require_csrf();
        $body = json_body();
        $state = isset($body['state']) && is_array($body['state']) ? $body['state'] : $body;
        foreach (['employees', 'attendances', 'leaves'] as $key) {
            if (!isset($state[$key]) || !is_array($state[$key])) {
                json_out(['ok' => false, 'message' => 'Struktur data tidak valid: ' . $key], 400);
            }
        }
        $settings = isset($state['settings']) && is_array($state['settings']) ? $state['settings'] : [];

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->exec('DELETE FROM attendances');
            $pdo->exec('DELETE FROM leave_requests');
            $pdo->exec('DELETE FROM employees');

            $employeeStmt = $pdo->prepare(
                'INSERT INTO employees
                (id, employee_code, full_name, department, position, email, phone, is_active, photo, descriptors, sample_photos, sample_count, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($state['employees'] as $employee) {
                $employeeStmt->execute([
                    (int) ($employee['id'] ?? 0),
                    (string) ($employee['code'] ?? ''),
                    (string) ($employee['name'] ?? ''),
                    (string) ($employee['department'] ?? ''),
                    (string) ($employee['position'] ?? ''),
                    (string) ($employee['email'] ?? ''),
                    (string) ($employee['phone'] ?? ''),
                    !empty($employee['active']) ? 1 : 0,
                    $employee['photo'] ?? null,
                    json_encode($employee['descriptors'] ?? [], JSON_UNESCAPED_UNICODE),
                    json_encode($employee['samplePhotos'] ?? [], JSON_UNESCAPED_UNICODE),
                    (int) ($employee['sampleCount'] ?? 0),
                    (string) ($employee['createdAt'] ?? date('c')),
                ]);
            }

            $attendanceStmt = $pdo->prepare(
                'INSERT INTO attendances
                (id, employee_id, date, check_in, check_out, status, method, confidence, note)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($state['attendances'] as $record) {
                if (empty($record['date'])) {
                    continue;
                }
                $attendanceStmt->execute([
                    (int) ($record['id'] ?? 0),
                    (int) ($record['employeeId'] ?? 0),
                    (string) $record['date'],
                    ($record['checkIn'] ?? '') === '' ? null : (string) $record['checkIn'],
                    ($record['checkOut'] ?? '') === '' ? null : (string) $record['checkOut'],
                    (string) ($record['status'] ?? 'hadir'),
                    (string) ($record['method'] ?? 'manual'),
                    $record['confidence'] === null || $record['confidence'] === '' ? null : (float) $record['confidence'],
                    (string) ($record['note'] ?? ''),
                ]);
            }

            $leaveStmt = $pdo->prepare(
                'INSERT INTO leave_requests
                (id, employee_id, leave_type, start_date, end_date, reason, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($state['leaves'] as $leave) {
                if (empty($leave['startDate']) || empty($leave['endDate'])) {
                    continue;
                }
                $leaveStmt->execute([
                    (int) ($leave['id'] ?? 0),
                    (int) ($leave['employeeId'] ?? 0),
                    (string) ($leave['type'] ?? 'izin'),
                    (string) $leave['startDate'],
                    (string) $leave['endDate'],
                    (string) ($leave['reason'] ?? ''),
                    (string) ($leave['status'] ?? 'pending'),
                    (string) ($leave['createdAt'] ?? date('c')),
                ]);
            }

            $pdo->exec('DELETE FROM settings');
            $settingStmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
            foreach ($settings as $key => $value) {
                $settingStmt->execute([(string) $key, json_encode($value, JSON_UNESCAPED_UNICODE)]);
            }

            $pdo->exec('DELETE FROM app_meta');
            $metaStmt = $pdo->prepare('INSERT INTO app_meta (meta_key, meta_value) VALUES (?, ?)');
            $now = date('c');
            $metaStmt->execute(['createdAt', (string) ($state['meta']['createdAt'] ?? $now)]);
            $metaStmt->execute(['updatedAt', $now]);
            $metaStmt->execute(['seeded', '1']);

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }

        json_out(['ok' => true, 'updatedAt' => $now]);
    }

    if ($path === '/password' && $method === 'POST') {
        $admin = require_auth();
        require_csrf();
        $body = json_body();
        $current = (string) ($body['current'] ?? '');
        $next = (string) ($body['next'] ?? '');
        if (strlen($next) < 6) {
            json_out(['ok' => false, 'message' => 'Password baru minimal 6 karakter.'], 400);
        }
        $stmt = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([(int) $admin['id']]);
        $hash = (string) $stmt->fetchColumn();
        if (!password_verify($current, $hash)) {
            json_out(['ok' => false, 'message' => 'Password saat ini salah.'], 400);
        }
        $update = db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        $update->execute([password_hash($next, PASSWORD_DEFAULT), (int) $admin['id']]);
        json_out(['ok' => true]);
    }

    if ($path === '/kiosk/state' && $method === 'GET') {
        $settings = settings_map();
        $employees = db()->query('SELECT * FROM employees WHERE is_active = 1 ORDER BY full_name')->fetchAll();
        $today = local_now()->format('Y-m-d');
        $stmt = db()->prepare('SELECT * FROM attendances WHERE date = ? ORDER BY check_in');
        $stmt->execute([$today]);
        $attendances = $stmt->fetchAll();
        json_out([
            'ok' => true,
            'state' => [
                'version' => 1,
                'settings' => $settings,
                'admin' => ['username' => 'kiosk', 'name' => 'Kiosk'],
                'employees' => array_map(static fn (array $row): array => employee_payload($row, true), $employees),
                'attendances' => array_map('attendance_payload', $attendances),
                'leaves' => [],
                'meta' => ['updatedAt' => date('c')],
            ],
        ]);
    }

    if ($path === '/kiosk/attendance' && $method === 'POST') {
        $body = json_body();
        $employeeId = (int) ($body['employeeId'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM employees WHERE id = ? AND is_active = 1');
        $stmt->execute([$employeeId]);
        if ($stmt->fetch() === false) {
            json_out(['ok' => false, 'message' => 'Karyawan tidak ditemukan atau tidak aktif.'], 404);
        }

        $today = local_now()->format('Y-m-d');
        $checkIn = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($body['checkIn'] ?? '')) ? (string) $body['checkIn'] : null;
        $checkOut = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($body['checkOut'] ?? '')) ? (string) $body['checkOut'] : null;
        $status = in_array(($body['status'] ?? ''), ['hadir', 'terlambat', 'izin', 'sakit', 'cuti', 'alpha'], true)
            ? (string) $body['status'] : 'hadir';
        $method = in_array(($body['method'] ?? ''), ['face', 'manual', 'izin', 'leave'], true)
            ? (string) $body['method'] : 'face';
        $confidence = isset($body['confidence']) && $body['confidence'] !== null && $body['confidence'] !== ''
            ? (float) $body['confidence'] : null;
        $note = (string) ($body['note'] ?? '');

        $existing = db()->prepare('SELECT id FROM attendances WHERE employee_id = ? AND date = ?');
        $existing->execute([$employeeId, $today]);
        $id = $existing->fetchColumn();

        if ($id !== false) {
            $update = db()->prepare(
                'UPDATE attendances SET check_in = ?, check_out = ?, status = ?, method = ?, confidence = ?, note = ? WHERE id = ?'
            );
            $update->execute([$checkIn, $checkOut, $status, $method, $confidence, $note, (int) $id]);
        } else {
            $insert = db()->prepare(
                'INSERT INTO attendances (employee_id, date, check_in, check_out, status, method, confidence, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([$employeeId, $today, $checkIn, $checkOut, $status, $method, $confidence, $note]);
            $id = (int) db()->lastInsertId();
        }

        $record = db()->prepare('SELECT * FROM attendances WHERE id = ?');
        $record->execute([(int) $id]);
        json_out(['ok' => true, 'record' => attendance_payload($record->fetch())]);
    }

    json_out(['ok' => false, 'message' => 'Endpoint tidak ditemukan.'], 404);
} catch (Throwable $error) {
    error_log('[FacePresence HTML API] ' . $error->getMessage() . ' @ ' . $error->getFile() . ':' . $error->getLine());
    $debug = (bool) ($GLOBALS['html_db_config']['debug'] ?? false);
    json_out([
        'ok' => false,
        'message' => $debug ? $error->getMessage() : 'Terjadi kesalahan pada server database.',
    ], 500);
}
